<?php

declare(strict_types=1);

namespace App\Services;

use App\Database\Connection;
use App\Support\Auth;
use App\Support\Format;
use InvalidArgumentException;
use PDO;

final class InscricaoService
{
    /**
     * RN02: Gera o próximo número de inscrição único no formato AAG-2026-0006.
     */
    public static function proximoNumeroInscricao(?PDO $pdo = null): string
    {
        $pdo ??= Connection::get();
        $maxId = (int) $pdo->query('SELECT COALESCE(MAX(id), 0) FROM candidatos')->fetchColumn();
        return sprintf('AAG-2026-%04d', $maxId + 1);
    }

    /**
     * RF04 / RF05 / RN01 / RN02 / RN09: Cadastra candidato, valida prazo, obrigatoriedade PcD e capacidade de sala.
     *
     * @param array<string, mixed> $dados
     */
    public static function cadastrarCandidato(array $dados, ?PDO $pdo = null): string
    {
        $pdo ??= Connection::get();

        // RN01: Bloqueia novos cadastros administrativos após 5 dias do encerramento das inscrições
        if (!Auth::isRegistrationOpen()) {
            throw new InvalidArgumentException(
                'Bloqueado conforme RN01: O prazo de inscrições encerrou há mais de 5 dias no simulador de fase. Novos cadastros administrativos não são permitidos.'
            );
        }

        $nome = trim((string) ($dados['nome'] ?? ''));
        $cpfDigits = preg_replace('/\D+/', '', (string) ($dados['cpf'] ?? '')) ?? '';
        $dataNascimento = trim((string) ($dados['data_nascimento'] ?? ''));
        $email = trim((string) ($dados['email'] ?? ''));
        $cargoId = (int) ($dados['cargo_id'] ?? 0);
        $localProvaId = !empty($dados['local_prova_id']) ? (int) $dados['local_prova_id'] : null;
        $pcd = !empty($dados['pcd']) ? 1 : 0;
        $tipoDeficiencia = trim((string) ($dados['tipo_deficiencia'] ?? ''));
        $bancoInput = (string) ($dados['banco_codigo'] ?? '001');
        $statusPagInput = (string) ($dados['status_pagamento'] ?? 'pago');
        $bancoCodigo = in_array($bancoInput, ['001', '104'], true) ? $bancoInput : '001';
        $statusPagamento = in_array($statusPagInput, ['pago', 'pendente'], true) ? $statusPagInput : 'pago';

        if ($nome === '' || strlen($nome) < 3) {
            throw new InvalidArgumentException('Informe o nome completo do candidato (RF04).');
        }
        if (strlen($cpfDigits) !== 11) {
            throw new InvalidArgumentException('Informe um CPF válido contendo 11 dígitos numéricos (RF04).');
        }
        if ($dataNascimento === '') {
            throw new InvalidArgumentException('Informe a data de nascimento do candidato (necessária para desempate RN06).');
        }
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException('Informe um endereço de e-mail válido (RF04).');
        }
        if ($pcd === 1 && $tipoDeficiencia === '') {
            throw new InvalidArgumentException('Candidatos inscritos como PcD devem obrigatoriamente informar o Tipo de Deficiência / CID (RF04, RN09).');
        }
        if ($pcd === 0) {
            $tipoDeficiencia = '';
        }

        // Verifica duplicidade de CPF
        $stmtDup = $pdo->prepare('SELECT id FROM candidatos WHERE cpf = :cpf');
        $stmtDup->execute([':cpf' => $cpfDigits]);
        if ($stmtDup->fetchColumn()) {
            throw new InvalidArgumentException('Já existe um candidato inscrito com este CPF neste concurso (RF04).');
        }

        // Carrega Cargo e Edital
        $stmtCargo = $pdo->prepare(
            'SELECT c.*, e.taxa_inscricao
             FROM cargos c
             JOIN editais e ON e.id = c.edital_id
             WHERE c.id = :cid'
        );
        $stmtCargo->execute([':cid' => $cargoId]);
        $cargo = $stmtCargo->fetch();
        if (!$cargo) {
            throw new InvalidArgumentException('Selecione um Cargo/Localidade válido (RN09).');
        }

        $editalId = (int) $cargo['edital_id'];

        // RF05: Verifica capacidade do local/sala caso informado
        if ($localProvaId !== null) {
            self::validarCapacidadeSala($localProvaId, null, $pdo);
        }

        $pdo->beginTransaction();
        try {
            $numeroInscricao = self::proximoNumeroInscricao($pdo);
            $cpfFormatado = $cpfDigits;

            $stmtIns = $pdo->prepare(
                'INSERT INTO candidatos (
                    edital_id, cargo_id, local_prova_id, numero_inscricao, nome, cpf,
                    data_nascimento, email, pcd, tipo_deficiencia, status_pagamento,
                    presenca, status_concurso, criado_em
                 ) VALUES (
                    :eid, :cid, :lid, :num, :nome, :cpf,
                    :nasc, :email, :pcd, :def, :pag,
                    "pendente", "inscrito", :criado
                 )'
            );

            $stmtIns->execute([
                ':eid' => $editalId,
                ':cid' => $cargoId,
                ':lid' => $localProvaId,
                ':num' => $numeroInscricao,
                ':nome' => $nome,
                ':cpf' => $cpfFormatado,
                ':nasc' => $dataNascimento,
                ':email' => $email,
                ':pcd' => $pcd,
                ':def' => $tipoDeficiencia ?: null,
                ':pag' => $statusPagamento,
                ':criado' => date('Y-m-d H:i:s'),
            ]);

            $candidatoId = (int) $pdo->lastInsertId();

            // Registra boleto/arrecadação bancária correspondente (RNF06 / RF10)
            $bancoNome = $bancoCodigo === '001' ? 'Banco do Brasil S.A.' : 'Caixa Econômica Federal';
            $nossoNumero = sprintf('%s2026%06d', $bancoCodigo, $candidatoId);
            $pdo->prepare(
                'INSERT INTO financeiro_bancos (
                    edital_id, candidato_id, banco_codigo, banco_nome, nosso_numero,
                    valor, status_pagamento, data_pagamento, lote_remessa
                 ) VALUES (
                    :eid, :cid, :bcod, :bnome, :nosso,
                    :valor, :status, :dt_pag, :lote
                 )'
            )->execute([
                ':eid' => $editalId,
                ':cid' => $candidatoId,
                ':bcod' => $bancoCodigo,
                ':bnome' => $bancoNome,
                ':nosso' => $nossoNumero,
                ':valor' => (float) $cargo['taxa_inscricao'],
                ':status' => $statusPagamento,
                ':dt_pag' => $statusPagamento === 'pago' ? date('Y-m-d') : null,
                ':lote' => 'REM-2026-ONLINE',
            ]);

            AuditService::log(
                'INSCRICAO_CANDIDATO',
                "Inscrição {$numeroInscricao}",
                sprintf(
                    'Candidato %s (%s) inscrito no cargo %s — %s%s.',
                    $nome,
                    Format::maskCpf($cpfDigits),
                    $cargo['nome'],
                    $cargo['localidade'],
                    $pcd ? ' [Concorrência PcD]' : ''
                ),
                null,
                $pdo
            );

            $pdo->commit();
            return $numeroInscricao;
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * RF05: Aloca ou realoca candidato em um local/sala respeitando a capacidade máxima.
     */
    public static function alocarCandidatoSala(int $candidatoId, ?int $localProvaId, ?PDO $pdo = null): void
    {
        $pdo ??= Connection::get();

        if ($localProvaId !== null) {
            self::validarCapacidadeSala($localProvaId, $candidatoId, $pdo);
        }

        $pdo->prepare('UPDATE candidatos SET local_prova_id = :lid WHERE id = :cid')
            ->execute([
                ':lid' => $localProvaId,
                ':cid' => $candidatoId,
            ]);
    }

    private static function validarCapacidadeSala(int $localProvaId, ?int $ignorarCandidatoId, PDO $pdo): void
    {
        $stmtLocal = $pdo->prepare('SELECT * FROM locais_prova WHERE id = :id');
        $stmtLocal->execute([':id' => $localProvaId]);
        $local = $stmtLocal->fetch();

        if (!$local) {
            throw new InvalidArgumentException('Local de prova selecionado não existe (RF05).');
        }

        $sqlOcupados = 'SELECT COUNT(*) FROM candidatos WHERE local_prova_id = :lid';
        $params = [':lid' => $localProvaId];
        if ($ignorarCandidatoId !== null) {
            $sqlOcupados .= ' AND id != :cid';
            $params[':cid'] = $ignorarCandidatoId;
        }

        $stmtOcup = $pdo->prepare($sqlOcupados);
        $stmtOcup->execute($params);
        $ocupados = (int) $stmtOcup->fetchColumn();
        $capacidade = (int) $local['capacidade'];

        if ($ocupados >= $capacidade) {
            throw new InvalidArgumentException(
                sprintf(
                    'Capacidade máxima atingida (RF05): %s — %s (%d/%d lugares ocupados). Selecione ou cadastre outra sala.',
                    $local['nome_local'],
                    $local['sala'],
                    $ocupados,
                    $capacidade
                )
            );
        }
    }
}
