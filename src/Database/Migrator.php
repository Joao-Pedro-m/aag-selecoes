<?php

declare(strict_types=1);

namespace App\Database;

use App\Services\ExamService;
use PDO;

final class Migrator
{
    public static function isInitialized(PDO $pdo): bool
    {
        $stmt = $pdo->query("SELECT name FROM sqlite_master WHERE type='table' AND name='editais'");
        return (bool) $stmt->fetchColumn();
    }

    public static function migrateAndSeed(PDO $pdo): void
    {
        self::createSchema($pdo);
        self::seedDemoData($pdo);
    }

    private static function createSchema(PDO $pdo): void
    {
        $pdo->exec(
            'CREATE TABLE IF NOT EXISTS editais (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                codigo TEXT NOT NULL UNIQUE,
                titulo TEXT NOT NULL,
                orgao TEXT NOT NULL,
                taxa_inscricao REAL NOT NULL DEFAULT 0,
                minimo_geral_percentual REAL NOT NULL DEFAULT 50,
                data_abertura TEXT NOT NULL,
                data_encerramento TEXT NOT NULL,
                data_prova TEXT NOT NULL,
                status TEXT NOT NULL DEFAULT "aberto",
                correcao_executada INTEGER NOT NULL DEFAULT 0,
                resultado_final_consolidado INTEGER NOT NULL DEFAULT 0,
                criado_em TEXT NOT NULL
            );

            CREATE TABLE IF NOT EXISTS cargos (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                edital_id INTEGER NOT NULL,
                nome TEXT NOT NULL,
                localidade TEXT NOT NULL,
                vagas_totais INTEGER NOT NULL DEFAULT 1,
                vagas_pcd INTEGER NOT NULL DEFAULT 0,
                salario REAL NOT NULL DEFAULT 0,
                FOREIGN KEY (edital_id) REFERENCES editais(id) ON DELETE CASCADE
            );

            CREATE TABLE IF NOT EXISTS provas (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                edital_id INTEGER NOT NULL,
                titulo TEXT NOT NULL,
                tipo TEXT NOT NULL CHECK (tipo IN ("objetiva", "pratica")),
                carater TEXT NOT NULL CHECK (carater IN ("eliminatoria", "classificatoria", "eliminatoria_classificatoria")),
                qtd_questoes INTEGER,
                peso REAL NOT NULL DEFAULT 1,
                minimo_aprovacao_percentual REAL,
                FOREIGN KEY (edital_id) REFERENCES editais(id) ON DELETE CASCADE
            );

            CREATE TABLE IF NOT EXISTS locais_prova (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                edital_id INTEGER NOT NULL,
                nome_local TEXT NOT NULL,
                bloco TEXT NOT NULL,
                sala TEXT NOT NULL,
                endereco TEXT NOT NULL,
                capacidade INTEGER NOT NULL DEFAULT 10,
                horario TEXT NOT NULL DEFAULT "14:00",
                FOREIGN KEY (edital_id) REFERENCES editais(id) ON DELETE CASCADE
            );

            CREATE TABLE IF NOT EXISTS candidatos (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                edital_id INTEGER NOT NULL,
                cargo_id INTEGER NOT NULL,
                local_prova_id INTEGER,
                numero_inscricao TEXT NOT NULL UNIQUE,
                nome TEXT NOT NULL,
                cpf TEXT NOT NULL UNIQUE,
                data_nascimento TEXT NOT NULL,
                email TEXT NOT NULL,
                pcd INTEGER NOT NULL DEFAULT 0,
                tipo_deficiencia TEXT,
                status_pagamento TEXT NOT NULL DEFAULT "pago",
                presenca TEXT NOT NULL DEFAULT "pendente",
                acertos_objetiva INTEGER,
                nota_objetiva REAL,
                percentual_objetiva REAL,
                nota_pratica REAL,
                nota_final REAL,
                percentual_geral REAL,
                status_concurso TEXT NOT NULL DEFAULT "inscrito",
                motivo_eliminacao TEXT,
                classificacao_geral INTEGER,
                classificacao_pcd INTEGER,
                criterio_desempate TEXT,
                criado_em TEXT NOT NULL,
                FOREIGN KEY (edital_id) REFERENCES editais(id) ON DELETE CASCADE,
                FOREIGN KEY (cargo_id) REFERENCES cargos(id) ON DELETE CASCADE,
                FOREIGN KEY (local_prova_id) REFERENCES locais_prova(id) ON DELETE SET NULL
            );

            CREATE TABLE IF NOT EXISTS gabarito_oficial (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                prova_id INTEGER NOT NULL,
                numero_questao INTEGER NOT NULL,
                alternativa_correta TEXT NOT NULL,
                anulada INTEGER NOT NULL DEFAULT 0,
                atualizado_em TEXT NOT NULL,
                UNIQUE(prova_id, numero_questao),
                FOREIGN KEY (prova_id) REFERENCES provas(id) ON DELETE CASCADE
            );

            CREATE TABLE IF NOT EXISTS respostas_candidatos (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                candidato_id INTEGER NOT NULL,
                prova_id INTEGER NOT NULL,
                numero_questao INTEGER NOT NULL DEFAULT 0,
                alternativa_marcada TEXT,
                nota_pratica REAL,
                UNIQUE(candidato_id, prova_id, numero_questao),
                FOREIGN KEY (candidato_id) REFERENCES candidatos(id) ON DELETE CASCADE,
                FOREIGN KEY (prova_id) REFERENCES provas(id) ON DELETE CASCADE
            );

            CREATE TABLE IF NOT EXISTS recursos (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                prova_id INTEGER NOT NULL,
                numero_questao INTEGER NOT NULL,
                candidato_id INTEGER,
                argumentacao TEXT NOT NULL,
                parecer_tecnico TEXT NOT NULL,
                decisao TEXT NOT NULL,
                novo_gabarito TEXT,
                avaliado_por TEXT NOT NULL,
                criado_em TEXT NOT NULL,
                avaliado_em TEXT NOT NULL,
                FOREIGN KEY (prova_id) REFERENCES provas(id) ON DELETE CASCADE,
                FOREIGN KEY (candidato_id) REFERENCES candidatos(id) ON DELETE SET NULL
            );

            CREATE TABLE IF NOT EXISTS auditoria (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                perfil TEXT NOT NULL,
                acao TEXT NOT NULL,
                entidade TEXT NOT NULL,
                detalhes TEXT NOT NULL,
                ip TEXT NOT NULL DEFAULT "127.0.0.1",
                criado_em TEXT NOT NULL
            );

            CREATE TABLE IF NOT EXISTS financeiro_bancos (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                edital_id INTEGER NOT NULL,
                candidato_id INTEGER NOT NULL,
                banco_codigo TEXT NOT NULL,
                banco_nome TEXT NOT NULL,
                nosso_numero TEXT NOT NULL UNIQUE,
                valor REAL NOT NULL,
                status_pagamento TEXT NOT NULL,
                data_pagamento TEXT,
                lote_remessa TEXT NOT NULL,
                FOREIGN KEY (edital_id) REFERENCES editais(id) ON DELETE CASCADE,
                FOREIGN KEY (candidato_id) REFERENCES candidatos(id) ON DELETE CASCADE
            );'
        );
    }

    private static function seedDemoData(PDO $pdo): void
    {
        $pdo->beginTransaction();
        try {
            // 1. Edital aberto
            $pdo->prepare(
                'INSERT INTO editais (
                    codigo, titulo, orgao, taxa_inscricao, minimo_geral_percentual,
                    data_abertura, data_encerramento, data_prova, status,
                    correcao_executada, resultado_final_consolidado, criado_em
                 ) VALUES (
                    :codigo, :titulo, :orgao, :taxa, :minimo,
                    :abertura, :encerramento, :prova, "aberto",
                    1, 1, :criado
                 )'
            )->execute([
                ':codigo' => '01/2026',
                ':titulo' => 'Edital nº 01/2026 — Secretaria de Tecnologia do DF',
                ':orgao' => 'Secretaria de Estado de Ciência, Tecnologia e Inovação do DF (SECTI/DF)',
                ':taxa' => 95.00,
                ':minimo' => 50.0,
                ':abertura' => '2026-03-01',
                ':encerramento' => '2026-03-31',
                ':prova' => '2026-05-17',
                ':criado' => '2026-02-25 09:00:00',
            ]);
            $editalId = (int) $pdo->lastInsertId();

            // 2. Cargos/Localidades (RN09)
            $stmtCargo = $pdo->prepare(
                'INSERT INTO cargos (edital_id, nome, localidade, vagas_totais, vagas_pcd, salario)
                 VALUES (:eid, :nome, :loc, :totais, :pcd, :salario)'
            );
            $stmtCargo->execute([
                ':eid' => $editalId,
                ':nome' => 'Analista de Sistemas',
                ':loc' => 'Brasília/DF',
                ':totais' => 5,
                ':pcd' => 1,
                ':salario' => 9850.00,
            ]);
            $cargoAnalistaId = (int) $pdo->lastInsertId();

            $stmtCargo->execute([
                ':eid' => $editalId,
                ':nome' => 'Técnico em Redes',
                ':loc' => 'Taguatinga/DF',
                ':totais' => 8,
                ':pcd' => 2,
                ':salario' => 5420.00,
            ]);
            $cargoTecnicoId = (int) $pdo->lastInsertId();

            // 3. Provas configuradas (RN03, RN10)
            $stmtProva = $pdo->prepare(
                'INSERT INTO provas (edital_id, titulo, tipo, carater, qtd_questoes, peso, minimo_aprovacao_percentual)
                 VALUES (:eid, :titulo, :tipo, :carater, :qtd, :peso, :minimo)'
            );
            $stmtProva->execute([
                ':eid' => $editalId,
                ':titulo' => 'Prova Objetiva — Conhecimentos Específicos',
                ':tipo' => 'objetiva',
                ':carater' => 'eliminatoria',
                ':qtd' => 5,
                ':peso' => 2.0,
                ':minimo' => 60.0,
            ]);
            $provaObjetivaId = (int) $pdo->lastInsertId();

            $stmtProva->execute([
                ':eid' => $editalId,
                ':titulo' => 'Prova Prática',
                ':tipo' => 'pratica',
                ':carater' => 'classificatoria',
                ':qtd' => null,
                ':peso' => 1.0,
                ':minimo' => null,
            ]);
            $provaPraticaId = (int) $pdo->lastInsertId();

            // 4. Local de Prova
            $pdo->prepare(
                'INSERT INTO locais_prova (edital_id, nome_local, bloco, sala, endereco, capacidade, horario)
                 VALUES (:eid, :nome, :bloco, :sala, :end, :cap, :hor)'
            )->execute([
                ':eid' => $editalId,
                ':nome' => 'Centro Universitário de Brasília (CEUB)',
                ':bloco' => 'Bloco 1',
                ':sala' => 'Sala 104',
                ':end' => 'SEPN 707/907 — Asa Norte, Brasília/DF',
                ':cap' => 10,
                ':hor' => '14:00',
            ]);
            $localId = (int) $pdo->lastInsertId();

            // 5. Gabarito Oficial Inicial (RN10): 1-A, 2-B, 3-C, 4-D, 5-E
            $gabaritoInicial = [1 => 'A', 2 => 'B', 3 => 'C', 4 => 'D', 5 => 'E'];
            $stmtGab = $pdo->prepare(
                'INSERT INTO gabarito_oficial (prova_id, numero_questao, alternativa_correta, anulada, atualizado_em)
                 VALUES (:pid, :q, :alt, 0, :dt)'
            );
            foreach ($gabaritoInicial as $q => $alt) {
                $stmtGab->execute([
                    ':pid' => $provaObjetivaId,
                    ':q' => $q,
                    ':alt' => $alt,
                    ':dt' => '2026-05-18 08:30:00',
                ]);
            }

            // 6. 5 Candidatos pré-cadastrados para demonstrar todas as regras ao vivo
            $candidatosSeed = [
                [
                    // Candidato A (nasc. 1995) — Empatada com Candidato B (16,5 pts)
                    'cargo_id' => $cargoAnalistaId,
                    'numero_inscricao' => 'AAG-2026-0001',
                    'nome' => 'Amanda Ferreira Costa (Candidato A)',
                    'cpf' => '12345678901',
                    'data_nascimento' => '1995-09-23',
                    'email' => 'amanda.costa@exemplo.df.gov.br',
                    'pcd' => 0,
                    'tipo_deficiencia' => null,
                    'status_pagamento' => 'pago',
                    'presenca' => 'presente',
                    'nota_pratica' => 8.5,
                    'respostas' => [1 => 'A', 2 => 'B', 3 => 'C', 4 => 'D', 5 => 'B'], // 4 acertos (8,0) + 8,5 = 16,5
                    'banco' => ['001', 'Banco do Brasil S.A.', '2026-03-10', 'REM-BB-20260310'],
                ],
                [
                    // Candidato B (nasc. 1988) — Empatado com Candidato A (16,5 pts) -> vence desempate por maior idade (RN06)
                    'cargo_id' => $cargoAnalistaId,
                    'numero_inscricao' => 'AAG-2026-0002',
                    'nome' => 'Bruno Almeida Prado (Candidato B)',
                    'cpf' => '23456789012',
                    'data_nascimento' => '1988-04-12',
                    'email' => 'bruno.prado@exemplo.df.gov.br',
                    'pcd' => 0,
                    'tipo_deficiencia' => null,
                    'status_pagamento' => 'pago',
                    'presenca' => 'presente',
                    'nota_pratica' => 8.5,
                    'respostas' => [1 => 'A', 2 => 'B', 3 => 'C', 4 => 'D', 5 => 'A'], // 4 acertos (8,0) + 8,5 = 16,5
                    'banco' => ['001', 'Banco do Brasil S.A.', '2026-03-11', 'REM-BB-20260311'],
                ],
                [
                    // Candidato C (PcD aprovado)
                    'cargo_id' => $cargoAnalistaId,
                    'numero_inscricao' => 'AAG-2026-0003',
                    'nome' => 'Carlos Eduardo Mendes (Candidato C)',
                    'cpf' => '34567890123',
                    'data_nascimento' => '1992-06-15',
                    'email' => 'carlos.mendes@exemplo.df.gov.br',
                    'pcd' => 1,
                    'tipo_deficiencia' => 'Deficiência Física — Mobilidade Reduzida de Membros Inferiores (CID G82)',
                    'status_pagamento' => 'pago',
                    'presenca' => 'presente',
                    'nota_pratica' => 7.0,
                    'respostas' => [1 => 'A', 2 => 'B', 3 => 'C', 4 => 'A', 5 => 'E'], // 4 acertos (8,0) + 7,0 = 15,0
                    'banco' => ['104', 'Caixa Econômica Federal', '2026-03-14', 'REM-CEF-20260314'],
                ],
                [
                    // Candidato D — Abaixo do mínimo (eliminada por RN04 e RN05)
                    'cargo_id' => $cargoAnalistaId,
                    'numero_inscricao' => 'AAG-2026-0004',
                    'nome' => 'Daniela Rocha Lima (Candidato D)',
                    'cpf' => '45678901234',
                    'data_nascimento' => '1999-11-03',
                    'email' => 'daniela.lima@exemplo.df.gov.br',
                    'pcd' => 0,
                    'tipo_deficiencia' => null,
                    'status_pagamento' => 'pago',
                    'presenca' => 'presente',
                    'nota_pratica' => 4.5,
                    'respostas' => [1 => 'A', 2 => 'B', 3 => 'E', 4 => 'A', 5 => 'C'], // 2 acertos (4,0 = 40% < 60% RN04) + 4,5 = 8,5 (42,5% < 50% RN05)
                    'banco' => ['104', 'Caixa Econômica Federal', '2026-03-18', 'REM-CEF-20260318'],
                ],
                [
                    // Candidato E — Ausente (eliminado automaticamente por RF06) + pagamento pendente para demonstrar relatório financeiro
                    'cargo_id' => $cargoTecnicoId,
                    'numero_inscricao' => 'AAG-2026-0005',
                    'nome' => 'Eduardo Henrique Souza (Candidato E)',
                    'cpf' => '56789012345',
                    'data_nascimento' => '1994-02-28',
                    'email' => 'eduardo.souza@exemplo.df.gov.br',
                    'pcd' => 0,
                    'tipo_deficiencia' => null,
                    'status_pagamento' => 'pendente',
                    'presenca' => 'ausente',
                    'nota_pratica' => null,
                    'respostas' => [],
                    'banco' => ['001', 'Banco do Brasil S.A.', null, 'REM-BB-20260325'],
                ],
            ];

            $stmtCand = $pdo->prepare(
                'INSERT INTO candidatos (
                    edital_id, cargo_id, local_prova_id, numero_inscricao, nome, cpf,
                    data_nascimento, email, pcd, tipo_deficiencia, status_pagamento,
                    presenca, nota_pratica, status_concurso, criado_em
                 ) VALUES (
                    :eid, :cid, :lid, :num, :nome, :cpf,
                    :nasc, :email, :pcd, :def, :pag,
                    :presenca, :pratica, "inscrito", :criado
                 )'
            );

            $stmtRespObj = $pdo->prepare(
                'INSERT INTO respostas_candidatos (candidato_id, prova_id, numero_questao, alternativa_marcada, nota_pratica)
                 VALUES (:cid, :pid, :q, :alt, NULL)'
            );

            $stmtRespPrat = $pdo->prepare(
                'INSERT INTO respostas_candidatos (candidato_id, prova_id, numero_questao, alternativa_marcada, nota_pratica)
                 VALUES (:cid, :pid, 0, NULL, :nota)'
            );

            $stmtFin = $pdo->prepare(
                'INSERT INTO financeiro_bancos (
                    edital_id, candidato_id, banco_codigo, banco_nome, nosso_numero,
                    valor, status_pagamento, data_pagamento, lote_remessa
                 ) VALUES (
                    :eid, :cid, :bcod, :bnome, :nosso,
                    95.00, :status, :dt_pag, :lote
                 )'
            );

            foreach ($candidatosSeed as $idx => $c) {
                $stmtCand->execute([
                    ':eid' => $editalId,
                    ':cid' => $c['cargo_id'],
                    ':lid' => $localId,
                    ':num' => $c['numero_inscricao'],
                    ':nome' => $c['nome'],
                    ':cpf' => $c['cpf'],
                    ':nasc' => $c['data_nascimento'],
                    ':email' => $c['email'],
                    ':pcd' => $c['pcd'],
                    ':def' => $c['tipo_deficiencia'],
                    ':pag' => $c['status_pagamento'],
                    ':presenca' => $c['presenca'],
                    ':pratica' => $c['nota_pratica'],
                    ':criado' => sprintf('2026-03-%02d 10:15:00', 10 + $idx),
                ]);
                $cid = (int) $pdo->lastInsertId();

                foreach ($c['respostas'] as $q => $alt) {
                    $stmtRespObj->execute([
                        ':cid' => $cid,
                        ':pid' => $provaObjetivaId,
                        ':q' => $q,
                        ':alt' => $alt,
                    ]);
                }

                if ($c['nota_pratica'] !== null) {
                    $stmtRespPrat->execute([
                        ':cid' => $cid,
                        ':pid' => $provaPraticaId,
                        ':nota' => $c['nota_pratica'],
                    ]);
                }

                $stmtFin->execute([
                    ':eid' => $editalId,
                    ':cid' => $cid,
                    ':bcod' => $c['banco'][0],
                    ':bnome' => $c['banco'][1],
                    ':nosso' => sprintf('%s2026%06d', $c['banco'][0], $cid),
                    ':status' => $c['status_pagamento'],
                    ':dt_pag' => $c['banco'][2],
                    ':lote' => $c['banco'][3],
                ]);
            }

            // 7. Recurso demonstrativo inicial (Indeferido para preservar gabarito inicial A,B,C,D,E)
            $pdo->prepare(
                'INSERT INTO recursos (
                    prova_id, numero_questao, candidato_id, argumentacao, parecer_tecnico,
                    decisao, novo_gabarito, avaliado_por, criado_em, avaliado_em
                 ) VALUES (
                    :pid, 2, 4, :arg, :parecer,
                    "indeferido", NULL, "Supervisor de Seleção", "2026-05-18 14:10:00", "2026-05-19 09:20:00"
                 )'
            )->execute([
                ':pid' => $provaObjetivaId,
                ':arg' => 'Solicita anulação da Questão 2 alegando dupla interpretação acerca do protocolo TLS 1.3.',
                ':parecer' => 'Recurso indeferido. O enunciado especifica explicitamente o handshake 1-RTT da RFC 8446, mantendo-se a alternativa B.',
            ]);

            // 8. Logs iniciais de Auditoria (RNF03)
            $stmtAud = $pdo->prepare(
                'INSERT INTO auditoria (perfil, acao, entidade, detalhes, ip, criado_em)
                 VALUES (:perfil, :acao, :entidade, :detalhes, "127.0.0.1", :criado)'
            );
            $stmtAud->execute([
                ':perfil' => 'Supervisor de Seleção',
                ':acao' => 'CADASTRO_GABARITO_INICIAL',
                ':entidade' => "Prova #{$provaObjetivaId} (Prova Objetiva)",
                ':detalhes' => 'Gabarito oficial preliminar homologado (RN10): Q1:A, Q2:B, Q3:C, Q4:D, Q5:E.',
                ':criado' => '2026-05-18 08:30:00',
            ]);
            $stmtAud->execute([
                ':perfil' => 'Departamento de Resultados',
                ':acao' => 'RECURSO_INDEFERIDO',
                ':entidade' => "Prova #{$provaObjetivaId} — Questão 2",
                ':detalhes' => 'Recurso INDEFERIDO na Questão 2 (gabarito mantido: B) conforme parecer técnico da banca examinadora.',
                ':criado' => '2026-05-19 09:20:00',
            ]);

            // 9. Executa cálculo oficial e consolidação inicial (RN04, RN05, RN06)
            ExamService::corrigirEdital($editalId, true, false, null, $pdo);

            $stmtAud->execute([
                ':perfil' => 'Supervisor de Seleção',
                ':acao' => 'CONSOLIDACAO_RESULTADO_FINAL',
                ':entidade' => 'Edital #1 (01/2026)',
                ':detalhes' => 'Carga inicial processada: notas calculadas (RN04/RN05) e desempate por maior idade (RN06) aplicado entre Bruno Almeida (1988) e Amanda Costa (1995).',
                ':criado' => '2026-05-19 10:00:00',
            ]);

            $pdo->commit();
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }
}
