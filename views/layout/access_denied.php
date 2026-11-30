<?php

declare(strict_types=1);

use App\Support\Auth;
use App\Support\Format;

$autorizadosPorAba = [
    'editais' => [Auth::PERFIL_SELECAO => 'Departamento de Seleção (Cadastro Operacional)', Auth::PERFIL_SUPERVISOR => 'Supervisor de Seleção (Consulta/Auditoria)'],
    'inscricoes' => [Auth::PERFIL_SELECAO => 'Departamento de Seleção (Inscrições e Salas)', Auth::PERFIL_SUPERVISOR => 'Supervisor de Seleção (Consulta/Auditoria)'],
    'frequencia' => [Auth::PERFIL_RESULTADOS => 'Departamento de Resultados (Lançamento)', Auth::PERFIL_SUPERVISOR => 'Supervisor de Seleção (Consulta/Auditoria)'],
    'gabarito' => [Auth::PERFIL_SUPERVISOR => 'Supervisor de Seleção (Gabarito, Correção e Recursos)', Auth::PERFIL_RESULTADOS => 'Departamento de Resultados (Recursos)'],
    'financeiro' => [Auth::PERFIL_SUPERVISOR => 'Supervisor de Seleção (Exclusivo — RF10 / RNF01)'],
];

$perfisPermitidos = $autorizadosPorAba[$activeTab] ?? [Auth::PERFIL_SUPERVISOR => 'Supervisor de Seleção'];
?>
<section class="bg-white border border-rose-200 rounded-xl shadow-sm overflow-hidden">
    <div class="bg-rose-900 text-white px-6 py-4 flex items-center justify-between">
        <div class="flex items-center gap-3">
            <svg class="w-6 h-6 text-rose-300 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m0-10.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.75c0 5.592 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.57-.598-3.75h-.152c-3.196 0-6.1-1.249-8.25-3.286zm0 13.036h.008v.008H12v-.008z"/></svg>
            <div>
                <h1 class="text-lg font-bold">Acesso Negado — Controle de Perfil (RNF01)</h1>
                <p class="text-xs text-rose-200">Segregação institucional de funções da banca examinadora</p>
            </div>
        </div>
        <span class="font-mono-code text-xs font-bold px-2.5 py-1 rounded bg-rose-950/70 border border-rose-400/30">
            HTTP 403 • RNF01
        </span>
    </div>

    <div class="p-6 space-y-5">
        <p class="text-sm text-slate-700 leading-relaxed">
            O perfil ativo na sessão atual (<strong><?= Format::e(Auth::currentProfileLabel()) ?></strong>) não possui credencial de acesso a este módulo.
            Conforme o requisito não funcional <strong>RNF01</strong>, operações sensíveis do concurso são segregadas entre departamentos para garantir integridade e sigilo.
        </p>

        <div class="bg-slate-50 border border-slate-200 rounded-lg p-4">
            <h2 class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-3">
                Perfis Autorizados para este Módulo (Alternância em 1 Clique):
            </h2>
            <div class="flex flex-wrap gap-2.5">
                <?php foreach ($perfisPermitidos as $pKey => $pDescricao): ?>
                    <form method="POST" action="?tab=<?= Format::e($activeTab) ?>">
                        <input type="hidden" name="action" value="set_perfil">
                        <input type="hidden" name="redirect_tab" value="<?= Format::e($activeTab) ?>">
                        <input type="hidden" name="perfil" value="<?= Format::e($pKey) ?>">
                        <button
                            type="submit"
                            class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-navy-900 hover:bg-navy-800 text-white text-xs font-semibold shadow-sm transition cursor-pointer"
                        >
                            <span>Alternar para <?= Format::e($pDescricao) ?></span>
                            <span>→</span>
                        </button>
                    </form>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</section>
