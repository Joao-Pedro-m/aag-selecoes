<?php

declare(strict_types=1);

namespace App\Services;

use App\Database\Connection;
use App\Support\Format;
use InvalidArgumentException;
use PDO;

final class ExamService
{
    private const ALTERNATIVAS_VALIDAS = ['A', 'B', 'C', 'D', 'E'];

    /**
     * RN10 / RF07: Salva o Gabarito Oficial de uma prova objetiva.
     *
     * @param array<int|string, string> $alternativas
     */
    public static function salvarGabarito(int $provaId, array $alternativas, ?PDO $pdo = null): void
    {
        $pdo ??= Connection::get();

        $stmtProva = $pdo->prepare('SELECT * FROM provas WHERE id = :id');
        $stmtProva->execute([':id' => $provaId]);
        $prova = $stmtProva->fetch();

        if (!$prova || $prova['tipo'] !== 'objetiva') {
            throw new InvalidArgumentException('Prova objetiva não encontrada para cadastro de gabarito (RN03).');
        }

        $qtdQuestoes = (int) $prova['qtd_questoes'];
        $resumo = [];

        $pdo->beginTransaction();
        try {
            $stmtUpsert = $pdo->prepare(
                'INSERT INTO gabarito_oficial (prova_id, numero_questao, alternativa_correta, anulada, atualizado_em)
                 VALUES (:prova_id, :num, :alt, 0, :dt)
                 ON CONFLICT(prova_id, numero_questao) DO UPDATE SET
                    alternativa_correta = excluded.alternativa_correta,
                    anulada = 0,
                    atualizado_em = excluded.atualizado_em'
            );

            for ($q = 1; $q <= $qtdQuestoes; $q++) {
                $alt = strtoupper(trim((string) ($alternativas[$q] ?? '')));
                if (!in_array($alt, self::ALTERNATIVAS_VALIDAS, true)) {
                    throw new InvalidArgumentException("Questão {$q} possui alternativa inválida. Utilize A, B, C, D ou E (RN10).");
                }
                $stmtUpsert->execute([
                    ':prova_id' => $provaId,
                    ':num' => $q,
                    ':alt' => $alt,
                    ':dt' => date('Y-m-d H:i:s'),
                ]);
                $resumo[] = "Q{$q}:{$alt}";
            }

            AuditService::log(
                'ATUALIZACAO_GABARITO',
                "Prova #{$provaId} ({$prova['titulo']})",
                'Gabarito oficial atualizado (RN10): ' . implode(', ', $resumo),
                null,
                $pdo
            );

            $pdo->commit();
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * RF06: Registra frequência (Presente/Ausente), respostas objetivas e nota prática de um candidato.
     *
     * @param array<int|string, string> $respostasObjetivas
     */
    public static function salvarFrequenciaERespostas(
        int $candidatoId,
        string $presenca,
        int $provaObjetivaId,
        array $respostasObjetivas,
        ?float $notaPratica,
        ?int $provaPraticaId = null,
        ?PDO $pdo = null
    ): void {
        $pdo ??= Connection::get();

        if (!in_array($presenca, ['presente', 'ausente'], true)) {
            throw new InvalidArgumentException('Status de presença inválido. Selecione Presente ou Ausente (RF06).');
        }

        $stmtCand = $pdo->prepare('SELECT * FROM candidatos WHERE id = :id');
        $stmtCand->execute([':id' => $candidatoId]);
        $candidato = $stmtCand->fetch();

        if (!$candidato) {
            throw new InvalidArgumentException('Candidato não encontrado.');
        }

        $pdo->beginTransaction();
        try {
            if ($presenca === 'ausente') {
                // RF06: Ausente bloqueia respostas/notas e elimina automaticamente o candidato.
                $pdo->prepare('DELETE FROM respostas_candidatos WHERE candidato_id = :cid')
                    ->execute([':cid' => $candidatoId]);

                $pdo->prepare(
                    'UPDATE candidatos SET
                        presenca = :presenca,
                        acertos_objetiva = 0,
                        nota_objetiva = 0,
                        percentual_objetiva = 0,
                        nota_pratica = NULL,
                        nota_final = 0,
                        percentual_geral = 0,
                        status_concurso = :status,
                        motivo_eliminacao = :motivo,
                        classificacao_geral = NULL,
                        classificacao_pcd = NULL,
                        criterio_desempate = NULL
                     WHERE id = :id'
                )->execute([
                    ':presenca' => 'ausente',
                    ':status' => 'eliminado',
                    ':motivo' => 'Eliminado automaticamente por ausência na prova (RF06)',
                    ':id' => $candidatoId,
                ]);
            } else {
                if ($notaPratica !== null && ($notaPratica < 0.0 || $notaPratica > 10.0)) {
                    throw new InvalidArgumentException('A nota da Prova Prática deve estar entre 0,0 e 10,0 (RN03).');
                }

                $stmtProva = $pdo->prepare('SELECT qtd_questoes FROM provas WHERE id = :id');
                $stmtProva->execute([':id' => $provaObjetivaId]);
                $qtdQuestoes = (int) ($stmtProva->fetchColumn() ?: 5);

                $stmtUpsertResp = $pdo->prepare(
                    'INSERT INTO respostas_candidatos (candidato_id, prova_id, numero_questao, alternativa_marcada, nota_pratica)
                     VALUES (:cid, :pid, :num, :alt, NULL)
                     ON CONFLICT(candidato_id, prova_id, numero_questao) DO UPDATE SET
                        alternativa_marcada = excluded.alternativa_marcada'
                );

                for ($q = 1; $q <= $qtdQuestoes; $q++) {
                    $alt = strtoupper(trim((string) ($respostasObjetivas[$q] ?? '')));
                    $altVal = in_array($alt, self::ALTERNATIVAS_VALIDAS, true) ? $alt : null;
                    $stmtUpsertResp->execute([
                        ':cid' => $candidatoId,
                        ':pid' => $provaObjetivaId,
                        ':num' => $q,
                        ':alt' => $altVal,
                    ]);
                }

                if ($provaPraticaId !== null) {
                    $pdo->prepare(
                        'INSERT INTO respostas_candidatos (candidato_id, prova_id, numero_questao, alternativa_marcada, nota_pratica)
                         VALUES (:cid, :pid, 0, NULL, :nota)
                         ON CONFLICT(candidato_id, prova_id, numero_questao) DO UPDATE SET
                            nota_pratica = excluded.nota_pratica'
                    )->execute([
                        ':cid' => $candidatoId,
                        ':pid' => $provaPraticaId,
                        ':nota' => $notaPratica,
                    ]);
                }

                $pdo->prepare(
                    'UPDATE candidatos SET
                        presenca = :presenca,
                        nota_pratica = :nota_pratica,
                        status_concurso = CASE WHEN status_concurso = "eliminado" AND motivo_eliminacao LIKE "%ausência%" THEN "inscrito" ELSE status_concurso END,
                        motivo_eliminacao = CASE WHEN motivo_eliminacao LIKE "%ausência%" THEN NULL ELSE motivo_eliminacao END
                     WHERE id = :id'
                )->execute([
                    ':presenca' => 'presente',
                    ':nota_pratica' => $notaPratica,
                    ':id' => $candidatoId,
                ]);
            }

            $pdo->commit();
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * RF07 / RF08 / RN04 / RN05 / RN06 / RN11:
     * Executa correção objetiva (Resultado Parcial sem classificação) ou consolida Resultado Final (com classificação e desempate RN06).
     */
    public static function corrigirEdital(
        int $editalId,
        bool $consolidarResultadoFinal = false,
        bool $registrarAuditoria = true,
        ?string $motivoAuditoria = null,
        ?PDO $pdo = null
    ): void {
        $pdo ??= Connection::get();
        $ownTx = !$pdo->inTransaction();
        if ($ownTx) {
            $pdo->beginTransaction();
        }

        try {
            $stmtEdital = $pdo->prepare('SELECT * FROM editais WHERE id = :id');
            $stmtEdital->execute([':id' => $editalId]);
            $edital = $stmtEdital->fetch();
            if (!$edital) {
                throw new InvalidArgumentException('Edital não encontrado para correção.');
            }

            // Carrega provas do edital
            $stmtProvas = $pdo->prepare('SELECT * FROM provas WHERE edital_id = :eid ORDER BY id ASC');
            $stmtProvas->execute([':eid' => $editalId]);
            $provas = $stmtProvas->fetchAll();

            $provaObjetiva = null;
            $provaPratica = null;
            foreach ($provas as $p) {
                if ($p['tipo'] === 'objetiva' && $provaObjetiva === null) {
                    $provaObjetiva = $p;
                } elseif ($p['tipo'] === 'pratica' && $provaPratica === null) {
                    $provaPratica = $p;
                }
            }

            if (!$provaObjetiva) {
                throw new InvalidArgumentException('Nenhuma prova objetiva configurada para este edital.');
            }

            $qtdQuestoes = (int) $provaObjetiva['qtd_questoes'];
            $pesoObjetiva = (float) $provaObjetiva['peso'];
            $minimoObjetiva = (float) $provaObjetiva['minimo_aprovacao_percentual'];
            $maxObjetiva = $qtdQuestoes * $pesoObjetiva; // 5 * 2 = 10.0

            $pesoPratica = $provaPratica ? (float) $provaPratica['peso'] : 0.0;
            $maxPratica = $provaPratica ? (10.0 * $pesoPratica) : 0.0; // 10.0 * 1 = 10.0
            $maxTotal = $maxObjetiva + $maxPratica;
            if ($maxTotal <= 0) {
                $maxTotal = 10.0;
            }

            // Carrega gabarito oficial
            $stmtGab = $pdo->prepare(
                'SELECT numero_questao, alternativa_correta, anulada
                 FROM gabarito_oficial
                 WHERE prova_id = :pid
                 ORDER BY numero_questao ASC'
            );
            $stmtGab->execute([':pid' => $provaObjetiva['id']]);
            $gabaritoRows = $stmtGab->fetchAll();

            if (count($gabaritoRows) < $qtdQuestoes) {
                throw new InvalidArgumentException('Cadastre todas as questões do Gabarito Oficial antes de executar a correção (RN10).');
            }

            $gabarito = [];
            foreach ($gabaritoRows as $row) {
                $gabarito[(int) $row['numero_questao']] = [
                    'correta' => $row['alternativa_correta'],
                    'anulada' => (int) $row['anulada'] === 1,
                ];
            }

            // Carrega candidatos do edital
            $stmtCands = $pdo->prepare('SELECT * FROM candidatos WHERE edital_id = :eid ORDER BY id ASC');
            $stmtCands->execute([':eid' => $editalId]);
            $candidatos = $stmtCands->fetchAll();

            $stmtResp = $pdo->prepare(
                'SELECT numero_questao, alternativa_marcada
                 FROM respostas_candidatos
                 WHERE candidato_id = :cid AND prova_id = :pid AND numero_questao > 0'
            );

            $stmtUpdateCand = $pdo->prepare(
                'UPDATE candidatos SET
                    acertos_objetiva = :acertos,
                    nota_objetiva = :nota_obj,
                    percentual_objetiva = :perc_obj,
                    nota_final = :nota_final,
                    percentual_geral = :perc_geral,
                    status_concurso = :status,
                    motivo_eliminacao = :motivo,
                    classificacao_geral = NULL,
                    classificacao_pcd = NULL,
                    criterio_desempate = NULL
                 WHERE id = :id'
            );

            foreach ($candidatos as $cand) {
                $cid = (int) $cand['id'];

                if ($cand['presenca'] === 'ausente') {
                    $stmtUpdateCand->execute([
                        ':acertos' => 0,
                        ':nota_obj' => 0.0,
                        ':perc_obj' => 0.0,
                        ':nota_final' => 0.0,
                        ':perc_geral' => 0.0,
                        ':status' => 'eliminado',
                        ':motivo' => 'Eliminado automaticamente por ausência na prova (RF06)',
                        ':id' => $cid,
                    ]);
                    continue;
                }

                $stmtResp->execute([
                    ':cid' => $cid,
                    ':pid' => $provaObjetiva['id'],
                ]);
                $respostasMap = [];
                foreach ($stmtResp->fetchAll() as $r) {
                    $respostasMap[(int) $r['numero_questao']] = $r['alternativa_marcada'];
                }

                $acertos = 0;
                for ($q = 1; $q <= $qtdQuestoes; $q++) {
                    $gabQ = $gabarito[$q] ?? null;
                    if (!$gabQ) {
                        continue;
                    }
                    // RN11: Questão anulada atribui o ponto a todos os candidatos presentes.
                    if ($gabQ['anulada']) {
                        $acertos++;
                    } elseif (($respostasMap[$q] ?? null) === $gabQ['correta']) {
                        $acertos++;
                    }
                }

                $notaObjetiva = round($acertos * $pesoObjetiva, 2);
                $percObjetiva = round(($acertos / $qtdQuestoes) * 100.0, 2);
                $notaPratica = $provaPratica ? round(((float) ($cand['nota_pratica'] ?? 0.0)) * $pesoPratica, 2) : 0.0;
                $notaFinal = round($notaObjetiva + $notaPratica, 2);
                $percGeral = round(($notaFinal / $maxTotal) * 100.0, 2);

                $motivosEliminacao = [];
                if (str_contains((string) $provaObjetiva['carater'], 'eliminatoria') && $percObjetiva < $minimoObjetiva) {
                    $motivosEliminacao[] = sprintf(
                        'RN04: %.0f%% na Prova Objetiva (mín. %.0f%%)',
                        $percObjetiva,
                        $minimoObjetiva
                    );
                }

                $minimoGeral = (float) $edital['minimo_geral_percentual'];
                if ($percGeral < $minimoGeral) {
                    $motivosEliminacao[] = sprintf(
                        'RN05: %.1f%% no aproveitamento geral (mín. %.0f%%)',
                        $percGeral,
                        $minimoGeral
                    );
                }

                if (!empty($motivosEliminacao)) {
                    $status = 'eliminado';
                    $motivo = implode(' e ', $motivosEliminacao);
                } else {
                    $status = $consolidarResultadoFinal ? 'aprovado' : 'habilitado';
                    $motivo = null;
                }

                $stmtUpdateCand->execute([
                    ':acertos' => $acertos,
                    ':nota_obj' => $notaObjetiva,
                    ':perc_obj' => $percObjetiva,
                    ':nota_final' => $notaFinal,
                    ':perc_geral' => $percGeral,
                    ':status' => $status,
                    ':motivo' => $motivo,
                    ':id' => $cid,
                ]);
            }

            if ($consolidarResultadoFinal) {
                self::aplicarClassificacaoEDesempate($editalId, $pdo);
                $pdo->prepare(
                    'UPDATE editais SET correcao_executada = 1, resultado_final_consolidado = 1 WHERE id = :id'
                )->execute([':id' => $editalId]);
            } else {
                $pdo->prepare(
                    'UPDATE editais SET correcao_executada = 1, resultado_final_consolidado = 0 WHERE id = :id'
                )->execute([':id' => $editalId]);
            }

            if ($registrarAuditoria) {
                $acao = $consolidarResultadoFinal ? 'CONSOLIDACAO_RESULTADO_FINAL' : 'EXECUCAO_CORRECAO_PARCIAL';
                $detalhePadrao = $consolidarResultadoFinal
                    ? 'Resultado Final consolidado com aplicação automática de classificação por cargo e desempate por maior idade (RN06).'
                    : 'Correção objetiva executada gerando Resultado Parcial sem classificação (RF07, RN04, RN05).';

                AuditService::log(
                    $acao,
                    "Edital #{$editalId} ({$edital['codigo']})",
                    $motivoAuditoria ?? $detalhePadrao,
                    null,
                    $pdo
                );
            }

            if ($ownTx) {
                $pdo->commit();
            }
        } catch (\Throwable $e) {
            if ($ownTx && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * RN06 / RN09: Aplica classificação por Cargo (Geral e PcD) com desempate por maior idade (data_nascimento ASC).
     */
    private static function aplicarClassificacaoEDesempate(int $editalId, PDO $pdo): void
    {
        $stmtCargos = $pdo->prepare('SELECT * FROM cargos WHERE edital_id = :eid ORDER BY id ASC');
        $stmtCargos->execute([':eid' => $editalId]);
        $cargos = $stmtCargos->fetchAll();

        $stmtAprovados = $pdo->prepare(
            'SELECT * FROM candidatos
             WHERE edital_id = :eid AND cargo_id = :cargo_id AND status_concurso != "eliminado"
             ORDER BY nota_final DESC, data_nascimento ASC, nota_objetiva DESC, id ASC'
        );

        $stmtUpdateRank = $pdo->prepare(
            'UPDATE candidatos SET
                status_concurso = :status,
                classificacao_geral = :rank_geral,
                classificacao_pcd = :rank_pcd,
                criterio_desempate = :desempate
             WHERE id = :id'
        );

        foreach ($cargos as $cargo) {
            $stmtAprovados->execute([
                ':eid' => $editalId,
                ':cargo_id' => $cargo['id'],
            ]);
            $lista = $stmtAprovados->fetchAll();

            // Identifica notas finais empatadas dentro do mesmo cargo
            $contagemNotas = [];
            foreach ($lista as $item) {
                $chaveNota = number_format((float) $item['nota_final'], 2, '.', '');
                $contagemNotas[$chaveNota] = ($contagemNotas[$chaveNota] ?? 0) + 1;
            }

            $rankGeral = 0;
            $rankPcd = 0;

            foreach ($lista as $idx => $cand) {
                $rankGeral++;
                $isPcd = (int) $cand['pcd'] === 1;
                $meuRankPcd = null;
                if ($isPcd) {
                    $rankPcd++;
                    $meuRankPcd = $rankPcd;
                }

                $chaveNota = number_format((float) $cand['nota_final'], 2, '.', '');
                $desempate = null;

                if (($contagemNotas[$chaveNota] ?? 0) > 1) {
                    $idade = Format::ageInYears((string) $cand['data_nascimento']);
                    $nascBr = Format::dateBr((string) $cand['data_nascimento']);
                    // Verifica se ganhou posição sobre o próximo empatado
                    $prevNota = isset($lista[$idx - 1])
                        ? number_format((float) $lista[$idx - 1]['nota_final'], 2, '.', '')
                        : null;

                    if ($prevNota !== $chaveNota) {
                        $desempate = "Prioridade por maior idade — RN06 ({$idade} anos, nasc. {$nascBr})";
                    } else {
                        $desempate = "Desempatado por idade — RN06 ({$idade} anos, nasc. {$nascBr})";
                    }
                }

                $stmtUpdateRank->execute([
                    ':status' => 'aprovado',
                    ':rank_geral' => $rankGeral,
                    ':rank_pcd' => $meuRankPcd,
                    ':desempate' => $desempate,
                    ':id' => $cand['id'],
                ]);
            }
        }
    }

    /**
     * RF08 / RN11 / RNF03: Registra e julga recurso administrativo contra questão da prova objetiva.
     * Se deferido, atualiza gabarito ou anula questão, recalcula automaticamente todas as notas,
     * grava auditoria e consolida o Resultado Final com classificação e desempate (RN06).
     */
    public static function registrarEJulgarRecurso(
        int $provaId,
        int $numeroQuestao,
        ?int $candidatoId,
        string $argumentacao,
        string $parecerTecnico,
        string $decisao,
        ?string $novoGabarito = null,
        ?PDO $pdo = null
    ): void {
        $pdo ??= Connection::get();

        $decisoesValidas = ['indeferido', 'deferido_alterar', 'deferido_anular'];
        if (!in_array($decisao, $decisoesValidas, true)) {
            throw new InvalidArgumentException('Decisão de recurso inválida (RN11).');
        }

        if (trim($argumentacao) === '' || trim($parecerTecnico) === '') {
            throw new InvalidArgumentException('Informe a fundamentação do recurso e o parecer técnico da banca (RF08).');
        }

        $stmtProva = $pdo->prepare('SELECT * FROM provas WHERE id = :id');
        $stmtProva->execute([':id' => $provaId]);
        $prova = $stmtProva->fetch();

        if (!$prova || $prova['tipo'] !== 'objetiva') {
            throw new InvalidArgumentException('Recursos de gabarito aplicam-se apenas a provas objetivas (RN03, RN11).');
        }

        $qtdQuestoes = (int) $prova['qtd_questoes'];
        if ($numeroQuestao < 1 || $numeroQuestao > $qtdQuestoes) {
            throw new InvalidArgumentException("Número de questão inválido (1 a {$qtdQuestoes}).");
        }

        $stmtGabAtual = $pdo->prepare(
            'SELECT * FROM gabarito_oficial WHERE prova_id = :pid AND numero_questao = :q'
        );
        $stmtGabAtual->execute([':pid' => $provaId, ':q' => $numeroQuestao]);
        $gabAtual = $stmtGabAtual->fetch();

        if (!$gabAtual) {
            throw new InvalidArgumentException('Cadastre o Gabarito Oficial antes de registrar recursos (RN10).');
        }

        $novoGabFormatado = $novoGabarito ? strtoupper(trim($novoGabarito)) : null;
        if ($decisao === 'deferido_alterar') {
            if (!$novoGabFormatado || !in_array($novoGabFormatado, self::ALTERNATIVAS_VALIDAS, true)) {
                throw new InvalidArgumentException('Para deferimento com alteração de gabarito, selecione a nova alternativa de A a E (RN11).');
            }
            if ($novoGabFormatado === $gabAtual['alternativa_correta'] && (int) $gabAtual['anulada'] === 0) {
                throw new InvalidArgumentException("A alternativa oficial da Questão {$numeroQuestao} já é '{$novoGabFormatado}'.");
            }
        } else {
            $novoGabFormatado = null;
        }

        $avaliador = \App\Support\Auth::currentProfileLabel();
        $agora = date('Y-m-d H:i:s');

        $pdo->beginTransaction();
        try {
            $stmtIns = $pdo->prepare(
                'INSERT INTO recursos (
                    prova_id, numero_questao, candidato_id, argumentacao, parecer_tecnico,
                    decisao, novo_gabarito, avaliado_por, criado_em, avaliado_em
                 ) VALUES (
                    :pid, :q, :cid, :arg, :parecer,
                    :decisao, :novo_gab, :avaliador, :criado, :avaliado
                 )'
            );

            $stmtIns->execute([
                ':pid' => $provaId,
                ':q' => $numeroQuestao,
                ':cid' => $candidatoId ?: null,
                ':arg' => trim($argumentacao),
                ':parecer' => trim($parecerTecnico),
                ':decisao' => $decisao,
                ':novo_gab' => $novoGabFormatado,
                ':avaliador' => $avaliador,
                ':criado' => $agora,
                ':avaliado' => $agora,
            ]);

            $editalId = (int) $prova['edital_id'];
            $gabAnteriorDesc = ((int) $gabAtual['anulada'] === 1) ? 'ANULADA' : $gabAtual['alternativa_correta'];

            if ($decisao === 'deferido_alterar') {
                $pdo->prepare(
                    'UPDATE gabarito_oficial
                     SET alternativa_correta = :alt, anulada = 0, atualizado_em = :dt
                     WHERE prova_id = :pid AND numero_questao = :q'
                )->execute([
                    ':alt' => $novoGabFormatado,
                    ':dt' => $agora,
                    ':pid' => $provaId,
                    ':q' => $numeroQuestao,
                ]);

                $detalhe = "Recurso DEFERIDO (Alteração de Gabarito — RN11) na Questão {$numeroQuestao}: de '{$gabAnteriorDesc}' para '{$novoGabFormatado}'. Notas recalculadas e Resultado Final consolidado (RN06). Parecer: " . trim($parecerTecnico);

                self::corrigirEdital($editalId, true, false, null, $pdo);
                AuditService::log('RECURSO_DEFERIDO_ALTERACAO', "Prova #{$provaId} — Questão {$numeroQuestao}", $detalhe, $avaliador, $pdo);
            } elseif ($decisao === 'deferido_anular') {
                $pdo->prepare(
                    'UPDATE gabarito_oficial
                     SET anulada = 1, atualizado_em = :dt
                     WHERE prova_id = :pid AND numero_questao = :q'
                )->execute([
                    ':dt' => $agora,
                    ':pid' => $provaId,
                    ':q' => $numeroQuestao,
                ]);

                $detalhe = "Recurso DEFERIDO (Anulação de Questão — RN11) na Questão {$numeroQuestao} (anterior: '{$gabAnteriorDesc}'). Ponto atribuído a todos os candidatos presentes, notas recalculadas e Resultado Final consolidado (RN06). Parecer: " . trim($parecerTecnico);

                self::corrigirEdital($editalId, true, false, null, $pdo);
                AuditService::log('RECURSO_DEFERIDO_ANULACAO', "Prova #{$provaId} — Questão {$numeroQuestao}", $detalhe, $avaliador, $pdo);
            } else {
                $detalhe = "Recurso INDEFERIDO na Questão {$numeroQuestao} (gabarito mantido: '{$gabAnteriorDesc}'). Parecer: " . trim($parecerTecnico);
                AuditService::log('RECURSO_INDEFERIDO', "Prova #{$provaId} — Questão {$numeroQuestao}", $detalhe, $avaliador, $pdo);
            }

            $pdo->commit();
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }
}
