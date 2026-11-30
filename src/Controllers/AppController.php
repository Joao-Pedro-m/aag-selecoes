<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Database\Connection;
use App\Services\AuditService;
use App\Services\ExamService;
use App\Services\InscricaoService;
use App\Support\Auth;
use App\Support\Flash;
use InvalidArgumentException;
use PDO;

final class AppController
{
    private const VALID_TABS = [
        'dashboard',
        'editais',
        'inscricoes',
        'frequencia',
        'gabarito',
        'portal',
        'financeiro',
    ];

    public function resolveTab(): string
    {
        $tab = (string) ($_GET['tab'] ?? $_POST['redirect_tab'] ?? 'dashboard');
        return in_array($tab, self::VALID_TABS, true) ? $tab : 'dashboard';
    }

    public function handlePost(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            return;
        }

        $action = (string) ($_POST['action'] ?? '');
        $redirectTab = $this->resolveTab();
        $extraQuery = '';

        try {
            switch ($action) {
                case 'set_perfil':
                    $novoPerfil = (string) ($_POST['perfil'] ?? '');
                    if (Auth::setProfile($novoPerfil)) {
                        $info = Auth::profiles()[$novoPerfil];
                        Flash::add(
                            'info',
                            'Perfil de Sessão Alterado',
                            "Você está operando como «{$info['label']}». {$info['desc']}",
                            'RNF01'
                        );
                    }
                    break;

                case 'set_fase':
                    $novaFase = (int) ($_POST['fase'] ?? 1);
                    if (Auth::setPhase($novaFase)) {
                        $info = Auth::phases()[$novaFase];
                        Flash::add(
                            'info',
                            "Simulador de Data: {$info['label']}",
                            "{$info['simDate']} — {$info['desc']}",
                            'RN01 / RN07 / RN08'
                        );
                    }
                    break;

                case 'reset_demo':
                    Connection::reset();
                    Auth::setProfile(Auth::PERFIL_SUPERVISOR);
                    Auth::setPhase(Auth::FASE_INSCRICOES_ABERTAS);
                    $redirectTab = 'dashboard';
                    Flash::add(
                        'success',
                        'Ambiente de Demonstração Restaurado',
                        'O arquivo SQLite foi recriado com todos os dados iniciais (Edital 01/2026, 2 cargos, 2 provas, CEUB Sala 104 e 5 candidatos de teste).',
                        'SEED DEMO'
                    );
                    break;

                case 'criar_edital':
                    $this->requirePermission('manage_editais', 'Apenas o Departamento de Seleção pode cadastrar novos editais.');
                    $this->criarEdital($_POST);
                    $redirectTab = 'editais';
                    break;

                case 'criar_cargo':
                    $this->requirePermission('manage_editais', 'Apenas o Departamento de Seleção pode cadastrar cargos e vagas.');
                    $this->criarCargo($_POST);
                    $redirectTab = 'editais';
                    break;

                case 'criar_prova':
                    $this->requirePermission('manage_editais', 'Apenas o Departamento de Seleção pode configurar provas do edital.');
                    $this->criarProva($_POST);
                    $redirectTab = 'editais';
                    break;

                case 'criar_local':
                    $this->requirePermission('manage_inscricoes', 'Apenas o Departamento de Seleção pode cadastrar locais e salas de prova.');
                    $this->criarLocalProva($_POST);
                    $redirectTab = 'inscricoes';
                    break;

                case 'cadastrar_candidato':
                    $this->requirePermission('manage_inscricoes', 'Apenas o Departamento de Seleção pode realizar inscrições administrativas.');
                    $numInscricao = InscricaoService::cadastrarCandidato($_POST);
                    Flash::add(
                        'success',
                        'Inscrição Confirmada com Sucesso',
                        "Candidato cadastrado sob o número automático {$numInscricao} e vinculado à remessa bancária.",
                        'RF04 / RN02'
                    );
                    $redirectTab = 'inscricoes';
                    break;

                case 'alocar_sala':
                    $this->requirePermission('manage_inscricoes', 'Apenas o Departamento de Seleção pode alocar candidatos em salas de prova.');
                    $cid = (int) ($_POST['candidato_id'] ?? 0);
                    $lid = ($_POST['local_prova_id'] ?? '') !== '' ? (int) $_POST['local_prova_id'] : null;
                    InscricaoService::alocarCandidatoSala($cid, $lid);
                    Flash::add(
                        'success',
                        'Alocação de Sala Atualizada',
                        'O local de realização de prova do candidato foi atualizado respeitando o limite da sala.',
                        'RF05'
                    );
                    $redirectTab = 'inscricoes';
                    break;

                case 'salvar_frequencia_respostas':
                    $this->requirePermission('manage_frequencia', 'Apenas o Departamento de Resultados pode registrar frequência, cartão-resposta e nota prática.');
                    $cid = (int) ($_POST['candidato_id'] ?? 0);
                    $presenca = (string) ($_POST['presenca'] ?? 'presente');
                    $provaObjId = (int) ($_POST['prova_objetiva_id'] ?? 0);
                    $provaPratId = !empty($_POST['prova_pratica_id']) ? (int) $_POST['prova_pratica_id'] : null;
                    $respostas = is_array($_POST['respostas'] ?? null) ? $_POST['respostas'] : [];
                    $notaPraticaRaw = trim((string) ($_POST['nota_pratica'] ?? ''));
                    $notaPratica = $notaPraticaRaw !== '' ? (float) str_replace(',', '.', $notaPraticaRaw) : null;

                    ExamService::salvarFrequenciaERespostas(
                        $cid,
                        $presenca,
                        $provaObjId,
                        $respostas,
                        $notaPratica,
                        $provaPratId
                    );

                    if ($presenca === 'ausente') {
                        Flash::add(
                            'warning',
                            'Ausência Registrada — Candidato Eliminado',
                            'Candidato marcado como AUSENTE: respostas bloqueadas e eliminação automática aplicada.',
                            'RF06'
                        );
                    } else {
                        Flash::add(
                            'success',
                            'Frequência e Respostas Salvas',
                            'Cartão-resposta objetivo e nota da prova prática registrados. Solicite ao Supervisor a execução da correção na aba Gabarito para atualizar os resultados.',
                            'RF06 / RN03'
                        );
                    }
                    $redirectTab = 'frequencia';
                    break;

                case 'salvar_gabarito':
                    $this->requirePermission('manage_gabarito', 'Apenas o Supervisor de Seleção pode cadastrar ou editar o Gabarito Oficial (RN10).');
                    $provaId = (int) ($_POST['prova_id'] ?? 0);
                    $alternativas = is_array($_POST['gabarito'] ?? null) ? $_POST['gabarito'] : [];
                    ExamService::salvarGabarito($provaId, $alternativas);
                    Flash::add(
                        'success',
                        'Gabarito Oficial Salvo',
                        'Alternativas oficiais registradas com trilha de auditoria. Clique em «Executar Correção Objetiva» para processar o Resultado Parcial.',
                        'RF07 / RN10 / RNF03'
                    );
                    $redirectTab = 'gabarito';
                    break;

                case 'executar_correcao':
                    $this->requirePermission('execute_correcao', 'Apenas o Supervisor de Seleção pode executar a correção objetiva oficial (RF07).');
                    $editalId = (int) ($_POST['edital_id'] ?? 1);
                    ExamService::corrigirEdital($editalId, false, true);
                    Flash::add(
                        'success',
                        'Correção Objetiva Executada — Resultado Parcial Gerado',
                        'Notas calculadas e cortes eliminatórios aplicados (RN04: 60% na Objetiva | RN05: 50% Geral). Resultado Parcial emitido SEM classificação.',
                        'RF07 / RN04 / RN05'
                    );
                    $redirectTab = 'gabarito';
                    break;

                case 'consolidar_final':
                    $this->requirePermission('consolidar_final', 'Apenas o Supervisor de Seleção pode homologar e consolidar o Resultado Final.');
                    $editalId = (int) ($_POST['edital_id'] ?? 1);
                    ExamService::corrigirEdital($editalId, true, true);
                    Flash::add(
                        'success',
                        'Resultado Final Consolidado com Classificação',
                        'Classificação por cargo/localidade e PcD gerada com critério automático de desempate por maior idade.',
                        'RF08 / RN06 / RN09'
                    );
                    $redirectTab = 'gabarito';
                    break;

                case 'registrar_recurso':
                    $this->requirePermission('manage_recursos', 'Apenas o Supervisor de Seleção ou o Departamento de Resultados podem registrar e julgar recursos.');
                    $provaId = (int) ($_POST['prova_id'] ?? 0);
                    $questao = (int) ($_POST['numero_questao'] ?? 0);
                    $cid = !empty($_POST['candidato_id']) ? (int) $_POST['candidato_id'] : null;
                    $arg = (string) ($_POST['argumentacao'] ?? '');
                    $parecer = (string) ($_POST['parecer_tecnico'] ?? '');
                    $decisao = (string) ($_POST['decisao'] ?? 'indeferido');
                    $novoGab = (string) ($_POST['novo_gabarito'] ?? '');

                    ExamService::registrarEJulgarRecurso($provaId, $questao, $cid, $arg, $parecer, $decisao, $novoGab);

                    if ($decisao === 'indeferido') {
                        Flash::add(
                            'info',
                            'Recurso Julgado: Indeferido',
                            "O recurso referente à Questão {$questao} foi indeferido. Gabarito mantido e decisão registrada no Log de Auditoria.",
                            'RF08 / RNF03'
                        );
                    } else {
                        $tipoDef = $decisao === 'deferido_anular'
                            ? 'Questão ANULADA (ponto atribuído a todos os candidatos presentes)'
                            : "Gabarito alterado para «{$novoGab}»";
                        Flash::add(
                            'success',
                            'Recurso Deferido — Recálculo e Resultado Final Consolidados',
                            "{$tipoDef}. Todas as notas foram recalculadas automaticamente, auditoria gravada e Resultado Final reclassificado com desempate por idade.",
                            'RN11 / RN06 / RNF03'
                        );
                    }
                    $redirectTab = 'gabarito';
                    break;

                case 'sincronizar_remessa':
                    $this->requirePermission('view_financeiro', 'Acesso exclusivo ao Supervisor de Seleção para conciliação bancária (RNF01 / RF10).');
                    $qtdBaixados = $this->conciliarPagamentosPendentes();
                    if ($qtdBaixados > 0) {
                        Flash::add(
                            'success',
                            'Arquivo Retorno CNAB240 Processado',
                            "{$qtdBaixados} inscrição(ões) pendente(s) compensada(s) via integração simulada dos bancos conveniados.",
                            'RF10 / RNF06'
                        );
                    } else {
                        Flash::add(
                            'info',
                            'Conciliação Bancária Sincronizada',
                            'Todos os boletos registrados nos lotes atuais já se encontram compensados.',
                            'RF10 / RNF06'
                        );
                    }
                    $redirectTab = 'financeiro';
                    break;
            }
        } catch (InvalidArgumentException $e) {
            $msg = $e->getMessage();
            $rule = 'VALIDAÇÃO';
            if (preg_match('/\b(RNF\d{2}|RN\d{2}|RF\d{2})\b/', $msg, $m)) {
                $rule = $m[1];
            }
            Flash::add('error', 'Operação Bloqueada pela Regra de Negócio', $msg, $rule);
        } catch (\Throwable $e) {
            Flash::add('error', 'Erro no Processamento', $e->getMessage(), 'ERRO');
        }

        header('Location: ?tab=' . urlencode($redirectTab) . $extraQuery);
        exit;
    }

    /**
     * Prepara todos os dados necessários para renderização das views.
     *
     * @return array<string, mixed>
     */
    public function buildViewData(string $activeTab): array
    {
        $pdo = Connection::get();

        // Verifica bloqueio de acesso à aba atual (RNF01)
        $tabAccessAllowed = Auth::canAccessTab($activeTab);
        if (!$tabAccessAllowed) {
            Flash::add(
                'error',
                'Acesso Restrito ao Módulo',
                sprintf(
                    'O perfil atual «%s» não possui permissão para acessar esta aba. Altere o perfil na barra superior para demonstrar o módulo.',
                    Auth::currentProfileLabel()
                ),
                'RNF01'
            );
        }

        $editais = $pdo->query('SELECT * FROM editais ORDER BY id ASC')->fetchAll();
        $editalAtivo = $editais[0] ?? null;
        $editalId = (int) ($editalAtivo['id'] ?? 1);

        // Cargos com contagem de inscritos e relação candidato/vaga
        $stmtCargos = $pdo->prepare(
            'SELECT c.*,
                    e.codigo AS edital_codigo,
                    COUNT(cand.id) AS total_inscritos,
                    SUM(CASE WHEN cand.pcd = 1 THEN 1 ELSE 0 END) AS inscritos_pcd
             FROM cargos c
             JOIN editais e ON e.id = c.edital_id
             LEFT JOIN candidatos cand ON cand.cargo_id = c.id
             GROUP BY c.id
             ORDER BY c.id ASC'
        );
        $stmtCargos->execute();
        $cargos = $stmtCargos->fetchAll();

        // Provas
        $provas = $pdo->query(
            'SELECT p.*, e.codigo AS edital_codigo
             FROM provas p
             JOIN editais e ON e.id = p.edital_id
             ORDER BY p.id ASC'
        )->fetchAll();

        $provaObjetiva = null;
        $provaPratica = null;
        foreach ($provas as $p) {
            if ((int) $p['edital_id'] === $editalId && $p['tipo'] === 'objetiva' && !$provaObjetiva) {
                $provaObjetiva = $p;
            }
            if ((int) $p['edital_id'] === $editalId && $p['tipo'] === 'pratica' && !$provaPratica) {
                $provaPratica = $p;
            }
        }

        // Locais de prova com ocupação
        $locaisProva = $pdo->query(
            'SELECT l.*,
                    COUNT(cand.id) AS ocupados
             FROM locais_prova l
             LEFT JOIN candidatos cand ON cand.local_prova_id = l.id
             GROUP BY l.id
             ORDER BY l.id ASC'
        )->fetchAll();

        // Candidatos completos
        $candidatos = $pdo->query(
            'SELECT cand.*,
                    cg.nome AS cargo_nome,
                    cg.localidade AS cargo_localidade,
                    cg.vagas_totais AS cargo_vagas_totais,
                    cg.vagas_pcd AS cargo_vagas_pcd,
                    lp.nome_local,
                    lp.bloco AS local_bloco,
                    lp.sala AS local_sala,
                    lp.endereco AS local_endereco,
                    lp.horario AS local_horario
             FROM candidatos cand
             JOIN cargos cg ON cg.id = cand.cargo_id
             LEFT JOIN locais_prova lp ON lp.id = cand.local_prova_id
             ORDER BY cand.id ASC'
        )->fetchAll();

        // Mapa de respostas objetivas por candidato
        $respostasPorCandidato = [];
        if ($provaObjetiva) {
            $stmtResps = $pdo->prepare(
                'SELECT candidato_id, numero_questao, alternativa_marcada
                 FROM respostas_candidatos
                 WHERE prova_id = :pid AND numero_questao > 0'
            );
            $stmtResps->execute([':pid' => $provaObjetiva['id']]);
            foreach ($stmtResps->fetchAll() as $r) {
                $respostasPorCandidato[(int) $r['candidato_id']][(int) $r['numero_questao']] = $r['alternativa_marcada'];
            }
        }

        // Gabarito Oficial da prova objetiva ativa
        $gabaritoOficial = [];
        if ($provaObjetiva) {
            $stmtGab = $pdo->prepare(
                'SELECT * FROM gabarito_oficial WHERE prova_id = :pid ORDER BY numero_questao ASC'
            );
            $stmtGab->execute([':pid' => $provaObjetiva['id']]);
            foreach ($stmtGab->fetchAll() as $g) {
                $gabaritoOficial[(int) $g['numero_questao']] = $g;
            }
        }

        // Recursos registrados
        $recursos = $pdo->query(
            'SELECT r.*,
                    p.titulo AS prova_titulo,
                    c.nome AS candidato_nome,
                    c.numero_inscricao AS candidato_inscricao
             FROM recursos r
             JOIN provas p ON p.id = r.prova_id
             LEFT JOIN candidatos c ON c.id = r.candidato_id
             ORDER BY r.id DESC'
        )->fetchAll();

        // Classificação ordenada para Resultado Final (agrupada por cargo)
        $resultadoPorCargo = [];
        foreach ($cargos as $cg) {
            $cidCargo = (int) $cg['id'];
            $aprovadosCargo = array_values(array_filter(
                $candidatos,
                static fn(array $c): bool => (int) $c['cargo_id'] === $cidCargo && $c['status_concurso'] !== 'eliminado'
            ));
            usort($aprovadosCargo, static function (array $a, array $b): int {
                $ra = $a['classificacao_geral'] ?? PHP_INT_MAX;
                $rb = $b['classificacao_geral'] ?? PHP_INT_MAX;
                if ($ra !== $rb) {
                    return $ra <=> $rb;
                }
                return ((float) $b['nota_final']) <=> ((float) $a['nota_final']);
            });

            $eliminadosCargo = array_values(array_filter(
                $candidatos,
                static fn(array $c): bool => (int) $c['cargo_id'] === $cidCargo && $c['status_concurso'] === 'eliminado'
            ));

            $resultadoPorCargo[$cidCargo] = [
                'cargo' => $cg,
                'classificados' => $aprovadosCargo,
                'eliminados' => $eliminadosCargo,
            ];
        }

        // Busca no Portal do Candidato (RF09)
        $buscaTermo = trim((string) ($_GET['busca'] ?? ''));
        $docSelecionado = (string) ($_GET['doc'] ?? 'cartao');
        $candidatoPortal = null;
        if ($buscaTermo !== '') {
            $cpfLimpo = preg_replace('/\D+/', '', $buscaTermo) ?? '';
            foreach ($candidatos as $c) {
                if (
                    strcasecmp($c['numero_inscricao'], $buscaTermo) === 0
                    || ($cpfLimpo !== '' && $c['cpf'] === $cpfLimpo)
                ) {
                    $candidatoPortal = $c;
                    break;
                }
            }
        } elseif (!empty($candidatos)) {
            // Pré-seleciona Candidato B (empatado em 1º lugar) ou Candidato A para facilitar demonstração imediata
            $candidatoPortal = $candidatos[1] ?? $candidatos[0];
        }

        // Relatório Financeiro (RF10 / RNF06) — carregado apenas se Supervisor
        $financeiroResumo = [];
        $financeiroLancamentos = [];
        if (Auth::canPerform('view_financeiro')) {
            $financeiroResumo = $pdo->query(
                'SELECT banco_codigo,
                        banco_nome,
                        COUNT(*) AS total_boletos,
                        SUM(CASE WHEN status_pagamento = "pago" THEN 1 ELSE 0 END) AS qtd_pagos,
                        SUM(CASE WHEN status_pagamento = "pendente" THEN 1 ELSE 0 END) AS qtd_pendentes,
                        SUM(CASE WHEN status_pagamento = "pago" THEN valor ELSE 0 END) AS total_arrecadado,
                        SUM(CASE WHEN status_pagamento = "pendente" THEN valor ELSE 0 END) AS total_pendente
                 FROM financeiro_bancos
                 GROUP BY banco_codigo, banco_nome
                 ORDER BY banco_codigo ASC'
            )->fetchAll();

            $financeiroLancamentos = $pdo->query(
                'SELECT fb.*,
                        c.numero_inscricao,
                        c.nome AS candidato_nome,
                        c.cpf AS candidato_cpf,
                        cg.nome AS cargo_nome
                 FROM financeiro_bancos fb
                 JOIN candidatos c ON c.id = fb.candidato_id
                 JOIN cargos cg ON cg.id = c.cargo_id
                 ORDER BY fb.id ASC'
            )->fetchAll();
        }

        // Métricas gerais para o Dashboard
        $totalVagasGerais = 0;
        $totalVagasPcd = 0;
        foreach ($cargos as $cg) {
            $totalVagasGerais += (int) $cg['vagas_totais'];
            $totalVagasPcd += (int) $cg['vagas_pcd'];
        }
        $totalInscritos = count($candidatos);
        $totalPcdInscritos = count(array_filter($candidatos, static fn(array $c): bool => (int) $c['pcd'] === 1));
        $totalPresentes = count(array_filter($candidatos, static fn(array $c): bool => $c['presenca'] === 'presente'));
        $totalAusentes = count(array_filter($candidatos, static fn(array $c): bool => $c['presenca'] === 'ausente'));
        $totalAprovados = count(array_filter($candidatos, static fn(array $c): bool => in_array($c['status_concurso'], ['aprovado', 'habilitado'], true)));
        $totalEliminados = count(array_filter($candidatos, static fn(array $c): bool => $c['status_concurso'] === 'eliminado'));

        return [
            'activeTab' => $activeTab,
            'tabAccessAllowed' => $tabAccessAllowed,
            'perfilAtual' => Auth::currentProfile(),
            'perfis' => Auth::profiles(),
            'faseAtual' => Auth::currentPhase(),
            'fases' => Auth::phases(),
            'flashes' => Flash::consumeAll(),
            'editais' => $editais,
            'editalAtivo' => $editalAtivo,
            'cargos' => $cargos,
            'provas' => $provas,
            'provaObjetiva' => $provaObjetiva,
            'provaPratica' => $provaPratica,
            'locaisProva' => $locaisProva,
            'candidatos' => $candidatos,
            'proximoNumeroInscricao' => InscricaoService::proximoNumeroInscricao($pdo),
            'respostasPorCandidato' => $respostasPorCandidato,
            'gabaritoOficial' => $gabaritoOficial,
            'recursos' => $recursos,
            'auditoria' => AuditService::latest(40),
            'resultadoPorCargo' => $resultadoPorCargo,
            'buscaTermo' => $buscaTermo,
            'docSelecionado' => $docSelecionado,
            'candidatoPortal' => $candidatoPortal,
            'financeiroResumo' => $financeiroResumo,
            'financeiroLancamentos' => $financeiroLancamentos,
            'metricas' => [
                'totalInscritos' => $totalInscritos,
                'totalPcdInscritos' => $totalPcdInscritos,
                'totalVagasGerais' => $totalVagasGerais,
                'totalVagasPcd' => $totalVagasPcd,
                'relacaoGeral' => $totalVagasGerais > 0 ? round($totalInscritos / $totalVagasGerais, 2) : 0.0,
                'totalPresentes' => $totalPresentes,
                'totalAusentes' => $totalAusentes,
                'totalAprovados' => $totalAprovados,
                'totalEliminados' => $totalEliminados,
            ],
        ];
    }

    private function requirePermission(string $action, string $reason): void
    {
        if (!Auth::canPerform($action)) {
            throw new InvalidArgumentException(
                sprintf(
                    'Acesso restrito — RNF01: Perfil atual «%s» bloqueado. %s',
                    Auth::currentProfileLabel(),
                    $reason
                )
            );
        }
    }

    /**
     * @param array<string, mixed> $post
     */
    private function criarEdital(array $post): void
    {
        $codigo = trim((string) ($post['codigo'] ?? ''));
        $titulo = trim((string) ($post['titulo'] ?? ''));
        $orgao = trim((string) ($post['orgao'] ?? ''));
        $taxa = (float) str_replace(',', '.', (string) ($post['taxa_inscricao'] ?? '0'));
        $minimo = (float) str_replace(',', '.', (string) ($post['minimo_geral_percentual'] ?? '50'));
        $abertura = trim((string) ($post['data_abertura'] ?? date('Y-m-d')));
        $encerramento = trim((string) ($post['data_encerramento'] ?? date('Y-m-d')));
        $dataProva = trim((string) ($post['data_prova'] ?? date('Y-m-d')));

        if ($codigo === '' || $titulo === '' || $orgao === '') {
            throw new InvalidArgumentException('Preencha código, título e órgão público do edital (RF01).');
        }
        if ($taxa < 0 || $minimo < 0 || $minimo > 100) {
            throw new InvalidArgumentException('Valores de taxa ou percentual mínimo geral inválidos (RF01, RN05).');
        }

        $pdo = Connection::get();
        $stmt = $pdo->prepare(
            'INSERT INTO editais (
                codigo, titulo, orgao, taxa_inscricao, minimo_geral_percentual,
                data_abertura, data_encerramento, data_prova, status, criado_em
             ) VALUES (
                :cod, :tit, :org, :taxa, :min, :ab, :enc, :prv, "aberto", :dt
             )'
        );
        $stmt->execute([
            ':cod' => $codigo,
            ':tit' => $titulo,
            ':org' => $orgao,
            ':taxa' => $taxa,
            ':min' => $minimo,
            ':ab' => $abertura,
            ':enc' => $encerramento,
            ':prv' => $dataProva,
            ':dt' => date('Y-m-d H:i:s'),
        ]);

        AuditService::log('CADASTRO_EDITAL', "Edital {$codigo}", "Edital «{$titulo}» cadastrado (RF01).", null, $pdo);
        Flash::add('success', 'Edital Cadastrado', "Edital {$codigo} registrado com sucesso.", 'RF01');
    }

    /**
     * @param array<string, mixed> $post
     */
    private function criarCargo(array $post): void
    {
        $editalId = (int) ($post['edital_id'] ?? 0);
        $nome = trim((string) ($post['nome'] ?? ''));
        $localidade = trim((string) ($post['localidade'] ?? ''));
        $vagasTotais = (int) ($post['vagas_totais'] ?? 0);
        $vagasPcd = (int) ($post['vagas_pcd'] ?? 0);
        $salario = (float) str_replace(',', '.', (string) ($post['salario'] ?? '0'));

        if ($editalId <= 0 || $nome === '' || $localidade === '') {
            throw new InvalidArgumentException('Informe edital, nome do cargo e localidade de lotação (RF02, RN09).');
        }
        if ($vagasTotais < 1 || $vagasPcd < 0 || $vagasPcd > $vagasTotais) {
            throw new InvalidArgumentException('Quantidade de vagas inválida: vagas PcD devem ser separadas e não podem exceder as vagas totais (RN09).');
        }

        $pdo = Connection::get();
        $pdo->prepare(
            'INSERT INTO cargos (edital_id, nome, localidade, vagas_totais, vagas_pcd, salario)
             VALUES (:eid, :nome, :loc, :tot, :pcd, :sal)'
        )->execute([
            ':eid' => $editalId,
            ':nome' => $nome,
            ':loc' => $localidade,
            ':tot' => $vagasTotais,
            ':pcd' => $vagasPcd,
            ':sal' => $salario,
        ]);

        Flash::add(
            'success',
            'Cargo e Localidade Cadastrados',
            "Cargo «{$nome} — {$localidade}» registrado com {$vagasTotais} vagas totais e {$vagasPcd} reservada(s) para PcD.",
            'RF02 / RN09'
        );
    }

    /**
     * @param array<string, mixed> $post
     */
    private function criarProva(array $post): void
    {
        $editalId = (int) ($post['edital_id'] ?? 0);
        $titulo = trim((string) ($post['titulo'] ?? ''));
        $tipo = (string) ($post['tipo'] ?? 'objetiva');
        $carater = (string) ($post['carater'] ?? 'eliminatoria');
        $peso = (float) str_replace(',', '.', (string) ($post['peso'] ?? '1'));

        if ($editalId <= 0 || $titulo === '' || !in_array($tipo, ['objetiva', 'pratica'], true)) {
            throw new InvalidArgumentException('Preencha corretamente os dados da prova (RF03).');
        }

        // RN03: Prova Prática armazena apenas nota final, sem intervalo de questões nem gabarito informatizado.
        if ($tipo === 'pratica') {
            $qtdQuestoes = null;
            $minimo = null;
        } else {
            $qtdQuestoes = (int) ($post['qtd_questoes'] ?? 5);
            $minimo = (float) str_replace(',', '.', (string) ($post['minimo_aprovacao_percentual'] ?? '60'));
            if ($qtdQuestoes < 1 || $qtdQuestoes > 100) {
                throw new InvalidArgumentException('Informe uma quantidade válida de questões para a prova objetiva (RF03).');
            }
        }

        $pdo = Connection::get();
        $pdo->prepare(
            'INSERT INTO provas (edital_id, titulo, tipo, carater, qtd_questoes, peso, minimo_aprovacao_percentual)
             VALUES (:eid, :tit, :tipo, :car, :qtd, :peso, :min)'
        )->execute([
            ':eid' => $editalId,
            ':tit' => $titulo,
            ':tipo' => $tipo,
            ':car' => $carater,
            ':qtd' => $qtdQuestoes,
            ':peso' => $peso > 0 ? $peso : 1.0,
            ':min' => $minimo,
        ]);

        $msgExtra = $tipo === 'pratica'
            ? 'Configurada como Prova Prática (RN03): sem questões nem gabarito informatizado, armazenando apenas a nota final.'
            : "Configurada como Prova Objetiva com {$qtdQuestoes} questões e mínimo de {$minimo}%.";

        Flash::add('success', 'Prova Configurada no Edital', $msgExtra, 'RF03 / RN03');
    }

    /**
     * @param array<string, mixed> $post
     */
    private function criarLocalProva(array $post): void
    {
        $editalId = (int) ($post['edital_id'] ?? 1);
        $nomeLocal = trim((string) ($post['nome_local'] ?? ''));
        $bloco = trim((string) ($post['bloco'] ?? ''));
        $sala = trim((string) ($post['sala'] ?? ''));
        $endereco = trim((string) ($post['endereco'] ?? ''));
        $capacidade = (int) ($post['capacidade'] ?? 10);
        $horario = trim((string) ($post['horario'] ?? '14:00'));

        if ($nomeLocal === '' || $sala === '' || $capacidade < 1) {
            throw new InvalidArgumentException('Informe instituição, sala e capacidade máxima válida (RF05).');
        }

        $pdo = Connection::get();
        $pdo->prepare(
            'INSERT INTO locais_prova (edital_id, nome_local, bloco, sala, endereco, capacidade, horario)
             VALUES (:eid, :nome, :bloco, :sala, :end, :cap, :hor)'
        )->execute([
            ':eid' => $editalId,
            ':nome' => $nomeLocal,
            ':bloco' => $bloco ?: 'Bloco Único',
            ':sala' => $sala,
            ':end' => $endereco ?: 'Brasília/DF',
            ':cap' => $capacidade,
            ':hor' => $horario ?: '14:00',
        ]);

        Flash::add(
            'success',
            'Sala de Prova Cadastrada',
            "{$nomeLocal} ({$bloco} — {$sala}) adicionada com capacidade para {$capacidade} candidatos.",
            'RF05'
        );
    }

    private function conciliarPagamentosPendentes(): int
    {
        $pdo = Connection::get();
        $pdo->beginTransaction();
        try {
            $pendentes = $pdo->query(
                'SELECT id, candidato_id FROM financeiro_bancos WHERE status_pagamento = "pendente"'
            )->fetchAll();

            if (!empty($pendentes)) {
                $hoje = date('Y-m-d');
                $pdo->prepare(
                    'UPDATE financeiro_bancos SET status_pagamento = "pago", data_pagamento = :dt WHERE status_pagamento = "pendente"'
                )->execute([':dt' => $hoje]);

                $pdo->exec('UPDATE candidatos SET status_pagamento = "pago" WHERE status_pagamento = "pendente"');

                AuditService::log(
                    'IMPORTACAO_RETORNO_BANCARIO',
                    'Conciliação Financeira CNAB240',
                    count($pendentes) . ' guia(s) pendente(s) compensada(s) via retorno simulado Banco do Brasil / Caixa (RNF06).',
                    null,
                    $pdo
                );
            }

            $pdo->commit();
            return count($pendentes);
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }
}
