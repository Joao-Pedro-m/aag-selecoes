<?php

declare(strict_types=1);

use App\Support\Format;

$taxaUnitaria = (float) ($editalAtivo['taxa_inscricao'] ?? 95.00);
$totalPagas = 0;
$totalPendentes = 0;
$valorArrecadado = 0.0;
$valorPendente = 0.0;

foreach ($financeiroResumo as $row) {
    $totalPagas += (int) $row['qtd_pagos'];
    $totalPendentes += (int) $row['qtd_pendentes'];
    $valorArrecadado += (float) $row['total_arrecadado'];
    $valorPendente += (float) $row['total_pendente'];
}
?>
<div class="space-y-6">
    <!-- Cabeçalho do Módulo Restrito -->
    <div class="bg-white border border-slate-200 rounded-xl p-5 shadow-sm flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex flex-wrap items-center gap-2">
                <span class="font-mono-code text-xs font-bold px-2 py-0.5 rounded bg-amber-500 text-slate-950">RF10 • RNF01 • RNF06</span>
                <h1 class="text-lg font-extrabold text-navy-900">Relatório Financeiro e Conciliação Bancária</h1>
            </div>
            <p class="text-xs text-slate-600 mt-1">
                Visão sigilosa <strong>exclusiva do Supervisor de Seleção</strong> (RNF01). Dados consolidados via remessa/retorno dos bancos conveniados (Banco do Brasil e Caixa Econômica Federal — RNF06).
            </p>
        </div>

        <form method="POST" action="?tab=financeiro">
            <input type="hidden" name="action" value="sincronizar_remessa">
            <button
                type="submit"
                id="btn-conciliar-cnab"
                class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-navy-900 hover:bg-navy-800 text-white text-xs font-bold shadow-sm transition cursor-pointer"
            >
                <span>Processar Retorno Bancário CNAB240 (RNF06)</span>
            </button>
        </form>
    </div>

    <!-- KPIs Financeiros -->
    <section class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white border border-slate-200 rounded-xl p-5 shadow-sm">
            <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">Taxa Unitária (Edital)</span>
            <strong class="block mt-2 text-2xl font-extrabold text-navy-900 font-mono-code"><?= Format::brl($taxaUnitaria) ?></strong>
            <span class="text-xs text-slate-500">Guia de Recolhimento Oficial</span>
        </div>

        <div class="bg-white border border-emerald-200 rounded-xl p-5 shadow-sm">
            <span class="text-xs font-semibold uppercase tracking-wider text-emerald-700">Inscrições Pagas</span>
            <strong class="block mt-2 text-2xl font-extrabold text-emerald-700 font-mono-code"><?= $totalPagas ?> guia(s)</strong>
            <span class="text-xs text-slate-500">Compensadas pelos bancos</span>
        </div>

        <div class="bg-white border border-amber-200 rounded-xl p-5 shadow-sm">
            <span class="text-xs font-semibold uppercase tracking-wider text-amber-700">Guias Pendentes</span>
            <strong class="block mt-2 text-2xl font-extrabold text-amber-700 font-mono-code"><?= $totalPendentes ?> guia(s)</strong>
            <span class="text-xs text-slate-500"><?= Format::brl($valorPendente) ?> em aberto</span>
        </div>

        <div class="bg-navy-900 text-white rounded-xl p-5 shadow-sm">
            <span class="text-xs font-semibold uppercase tracking-wider text-amber-300">Total Líquido Arrecadado</span>
            <strong class="block mt-2 text-2xl font-extrabold text-white font-mono-code"><?= Format::brl($valorArrecadado) ?></strong>
            <span class="text-xs text-slate-300">Previsão bruta: <?= Format::brl($valorArrecadado + $valorPendente) ?></span>
        </div>
    </section>

    <!-- Resumo por Instituição Financeira Conveniada (RNF06) -->
    <section class="bg-white border border-slate-200 rounded-xl shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200">
            <h2 class="text-sm font-bold text-navy-900">Arrecadação Consolidada por Banco Conveniado (RNF06)</h2>
        </div>
        <div class="overflow-x-auto table-scroll">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-slate-600 uppercase border-b border-slate-200">
                    <tr>
                        <th class="px-4 py-3">Cód. FEBRABAN</th>
                        <th class="px-4 py-3">Instituição Bancária Conveniada</th>
                        <th class="px-4 py-3 text-center">Guias Emitidas</th>
                        <th class="px-4 py-3 text-center">Pagas</th>
                        <th class="px-4 py-3 text-center">Pendentes</th>
                        <th class="px-4 py-3 text-right">Total Compensado</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php foreach ($financeiroResumo as $b): ?>
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3 font-mono-code font-bold text-navy-900"><?= Format::e($b['banco_codigo']) ?></td>
                            <td class="px-4 py-3 font-semibold text-slate-900"><?= Format::e($b['banco_nome']) ?></td>
                            <td class="px-4 py-3 text-center font-mono-code"><?= (int) $b['total_boletos'] ?></td>
                            <td class="px-4 py-3 text-center font-mono-code font-bold text-emerald-700"><?= (int) $b['qtd_pagos'] ?></td>
                            <td class="px-4 py-3 text-center font-mono-code font-bold text-amber-700"><?= (int) $b['qtd_pendentes'] ?></td>
                            <td class="px-4 py-3 text-right font-mono-code font-extrabold text-navy-900"><?= Format::brl((float) $b['total_arrecadado']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>

    <!-- Espelho Analítico de Remessas Bancárias -->
    <section class="bg-white border border-slate-200 rounded-xl shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200">
            <h2 class="text-sm font-bold text-navy-900">Espelho Analítico de Boletos / Guias Importadas</h2>
        </div>
        <div class="overflow-x-auto table-scroll">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-slate-600 uppercase border-b border-slate-200">
                    <tr>
                        <th class="px-4 py-3">Nosso Número</th>
                        <th class="px-4 py-3">Banco / Lote</th>
                        <th class="px-4 py-3">Inscrição / Candidato</th>
                        <th class="px-4 py-3 text-right">Valor</th>
                        <th class="px-4 py-3 text-center">Compensação</th>
                        <th class="px-4 py-3 text-center">Situação</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php foreach ($financeiroLancamentos as $item): ?>
                        <?php $pago = ($item['status_pagamento'] === 'pago'); ?>
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3 font-mono-code font-semibold text-slate-700"><?= Format::e($item['nosso_numero']) ?></td>
                            <td class="px-4 py-3">
                                <strong class="block text-slate-800"><?= Format::e($item['banco_codigo'] . ' — ' . $item['banco_nome']) ?></strong>
                                <span class="font-mono-code text-[11px] text-slate-500"><?= Format::e($item['lote_remessa']) ?></span>
                            </td>
                            <td class="px-4 py-3">
                                <span class="font-mono-code font-bold text-navy-800"><?= Format::e($item['numero_inscricao']) ?></span>
                                <span class="block text-slate-700"><?= Format::e($item['candidato_nome']) ?></span>
                            </td>
                            <td class="px-4 py-3 text-right font-mono-code font-bold"><?= Format::brl((float) $item['valor']) ?></td>
                            <td class="px-4 py-3 text-center font-mono-code text-slate-600"><?= Format::dateBr($item['data_pagamento']) ?></td>
                            <td class="px-4 py-3 text-center">
                                <span class="px-2.5 py-0.5 rounded font-bold uppercase text-[10px] <?= $pago ? 'bg-emerald-100 text-emerald-800 border border-emerald-200' : 'bg-amber-100 text-amber-800 border border-amber-200' ?>">
                                    <?= $pago ? 'Pago' : 'Pendente' ?>
                                </span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>
