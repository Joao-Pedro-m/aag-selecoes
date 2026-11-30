<?php

declare(strict_types=1);

namespace App\Support;

final class Auth
{
    public const PERFIL_SELECAO = 'selecao';
    public const PERFIL_RESULTADOS = 'resultados';
    public const PERFIL_SUPERVISOR = 'supervisor';
    public const PERFIL_CANDIDATO = 'candidato';

    public const FASE_INSCRICOES_ABERTAS = 1;
    public const FASE_PRAZO_ENCERRADO_5D = 2;
    public const FASE_POS_INSCRICAO_7D = 3;
    public const FASE_POS_PROVA_1D = 4;

    /**
     * @return array<string, array{label: string, short: string, badge: string, desc: string}>
     */
    public static function profiles(): array
    {
        return [
            self::PERFIL_SELECAO => [
                'label' => 'Departamento de Seleção',
                'short' => 'Depto. Seleção',
                'badge' => 'bg-sky-600 text-white',
                'desc' => 'Gestão de Editais, Cargos, Provas, Inscrições e Alocação de Salas (RF01–RF05)',
            ],
            self::PERFIL_RESULTADOS => [
                'label' => 'Departamento de Resultados',
                'short' => 'Depto. Resultados',
                'badge' => 'bg-indigo-600 text-white',
                'desc' => 'Lançamento de Frequência, Respostas Objetivas, Nota Prática e Recursos (RF06, RF08)',
            ],
            self::PERFIL_SUPERVISOR => [
                'label' => 'Supervisor de Seleção',
                'short' => 'Supervisor',
                'badge' => 'bg-amber-500 text-slate-950',
                'desc' => 'Gabarito Oficial, Execução de Correção, Julgamento de Recursos, Auditoria e Financeiro (RF07, RF08, RF10)',
            ],
            self::PERFIL_CANDIDATO => [
                'label' => 'Candidato',
                'short' => 'Candidato',
                'badge' => 'bg-emerald-600 text-white',
                'desc' => 'Consulta pública ao Concurso e emissão de comprovantes/resultados no Portal do Candidato (RF09)',
            ],
        ];
    }

    /**
     * @return array<int, array{label: string, simDate: string, desc: string, rules: string}>
     */
    public static function phases(): array
    {
        return [
            self::FASE_INSCRICOES_ABERTAS => [
                'label' => '1. Inscrições Abertas',
                'simDate' => '15/03/2026 (Período de Inscrições)',
                'desc' => 'Cadastros liberados. Documentos pós-inscrição (RN07) e pós-prova (RN08) aguardando prazo legal.',
                'rules' => 'Cadastros ON | RN07 Bloqueado | RN08 Bloqueado',
            ],
            self::FASE_PRAZO_ENCERRADO_5D => [
                'label' => '2. Prazo Encerrado (> 5 dias)',
                'simDate' => '06/04/2026 (6º dia após encerramento)',
                'desc' => 'Bloqueia novos cadastros administrativos de candidatos (RN01). Aguardando 7º dia para liberar Cartão/Locais (RN07).',
                'rules' => 'RN01 Bloqueia Cadastro | RN07 Bloqueado | RN08 Bloqueado',
            ],
            self::FASE_POS_INSCRICAO_7D => [
                'label' => '3. Pós-Inscrição (+7 dias)',
                'simDate' => '08/04/2026 (+7 dias após inscrições)',
                'desc' => 'Libera Cartão de Confirmação, Lista de Locais de Prova e Relação Candidato/Vaga (RN07).',
                'rules' => 'RN01 Bloqueado | RN07 Liberado | RN08 Bloqueado',
            ],
            self::FASE_POS_PROVA_1D => [
                'label' => '4. Pós-Prova (+1 dia)',
                'simDate' => '18/05/2026 (+1 dia após aplicação das provas)',
                'desc' => 'Libera Gabarito Oficial, Resultado Parcial e Resultado Final no Portal do Candidato (RN08).',
                'rules' => 'RN01 Bloqueado | RN07 Liberado | RN08 Liberado',
            ],
        ];
    }

    public static function currentProfile(): string
    {
        $perfil = $_SESSION['perfil'] ?? self::PERFIL_SUPERVISOR;
        return array_key_exists($perfil, self::profiles()) ? $perfil : self::PERFIL_SUPERVISOR;
    }

    public static function currentProfileLabel(): string
    {
        return self::profiles()[self::currentProfile()]['label'];
    }

    public static function setProfile(string $perfil): bool
    {
        if (!array_key_exists($perfil, self::profiles())) {
            return false;
        }
        $_SESSION['perfil'] = $perfil;
        return true;
    }

    public static function currentPhase(): int
    {
        $fase = (int) ($_SESSION['fase'] ?? self::FASE_INSCRICOES_ABERTAS);
        return array_key_exists($fase, self::phases()) ? $fase : self::FASE_INSCRICOES_ABERTAS;
    }

    public static function setPhase(int $fase): bool
    {
        if (!array_key_exists($fase, self::phases())) {
            return false;
        }
        $_SESSION['fase'] = $fase;
        return true;
    }

    /**
     * RNF01: Verifica acesso de visualização da aba por perfil.
     */
    public static function canAccessTab(string $tab, ?string $perfil = null): bool
    {
        $perfil ??= self::currentProfile();

        return match ($tab) {
            'dashboard', 'portal' => true,
            'editais', 'inscricoes' => in_array($perfil, [self::PERFIL_SELECAO, self::PERFIL_SUPERVISOR], true),
            'frequencia' => in_array($perfil, [self::PERFIL_RESULTADOS, self::PERFIL_SUPERVISOR], true),
            'gabarito' => in_array($perfil, [self::PERFIL_SUPERVISOR, self::PERFIL_RESULTADOS], true),
            'financeiro' => $perfil === self::PERFIL_SUPERVISOR,
            default => false,
        };
    }

    /**
     * RNF01: Verifica permissão para ações operacionais específicas.
     */
    public static function canPerform(string $action, ?string $perfil = null): bool
    {
        $perfil ??= self::currentProfile();

        return match ($action) {
            // RF01, RF02, RF03, RF04, RF05 — Depto. de Seleção (e Supervisor quando aplicável? No estudo de caso, exclusivo Depto de Seleção para cadastro operacional)
            'manage_editais', 'manage_inscricoes' => $perfil === self::PERFIL_SELECAO,
            // RF06 — Depto. de Resultados
            'manage_frequencia' => $perfil === self::PERFIL_RESULTADOS,
            // RF07, RN10 — Exclusivo Supervisor de Seleção
            'manage_gabarito', 'execute_correcao', 'consolidar_final' => $perfil === self::PERFIL_SUPERVISOR,
            // RF08, RN11 — Supervisor de Seleção e Depto. de Resultados
            'manage_recursos' => in_array($perfil, [self::PERFIL_SUPERVISOR, self::PERFIL_RESULTADOS], true),
            // RF10, RNF06 — Exclusivo Supervisor de Seleção
            'view_financeiro' => $perfil === self::PERFIL_SUPERVISOR,
            default => false,
        };
    }

    /**
     * RN01: Bloqueia cadastros administrativos após 5 dias do encerramento das inscrições.
     */
    public static function isRegistrationOpen(): bool
    {
        return self::currentPhase() === self::FASE_INSCRICOES_ABERTAS;
    }

    /**
     * RN07: Libera Cartão de Confirmação, Lista de Locais e Relação Candidato/Vaga 7 dias após inscrições.
     */
    public static function isPostRegistrationReleased(): bool
    {
        return self::currentPhase() >= self::FASE_POS_INSCRICAO_7D;
    }

    /**
     * RN08: Libera Gabarito Oficial, Resultado Parcial e Resultado Final 1 dia após prova.
     */
    public static function isPostExamReleased(): bool
    {
        return self::currentPhase() >= self::FASE_POS_PROVA_1D;
    }
}
