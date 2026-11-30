<?php

declare(strict_types=1);

use App\Support\Auth;
use App\Support\Format;

$isSupervisor = Auth::canPerform('manage_gabarito');
$podeRecursos = Auth::canPerform('manage_recursos');
$qtdQuestoes = (int) ($provaObjetiva['qtd_questoes'] ?? 5);
$provaObjId = (int) ($provaObjetiva['id'] ?? 1);
$editalId = (int) ($editalAtivo['id'] ?? 1);
$correcaoExecutada = (int) ($editalAtivo['correcao_executada'] ?? 0) === 1;
$finalConsolidado = (int) ($editalAtivo['resultado_final_consolidado'] ?? 0) === 1;
?>
<div class="space-y-6">
    <!-- Cabeçalho do Módulo -->
    <div class="bg-white border border-slate-200 rounded-xl p-5 shadow-sm flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
        <div>
            <div class="flex flex-wrap items-center gap-2">
                <span class="font-mono-code text-xs font-bold px-2 py-0.5 rounded bg-navy-900 text-white">RF07 • RF08 • RN10 • RN11 • RNF03</span>
                <h1 class="text-lg font-extrabold text-navy-900">Gabarito Oficial, Motor de Correção, Recursos e Auditoria</h1>
            </div>
            <p class="text-xs text-slate-600 mt-1">
                O cadastro/edição do Gabarito Oficial e a execução da correção são <strong>exclusivos do Supervisor de Seleção</strong> (RN10 / RNF01). Recursos deferidos recalculam notas automaticamente e consolidam o Resultado Final com desempate por idade (RN06 / RN11).
            </p>
        </div>

        <div class="flex flex-wrap gap-2">
            <?php if ($finalConsolidado): ?>
                <span class="px-3 py-1.5 rounded-lg bg-emerald-100 border border-emerald-300 text-emerald-900 text-xs font-bold">
                    ✓ Resultado Final Consolidado (RN06)
                </span>
            <?php elseif ($correcaoExecutada): ?>
                <span class="px-3 py-1.5 rounded-lg bg-sky-100 border border-sky-300 text-sky-900 text-xs font-bold">
                    ✓ Resultado Parcial Gerado (Sem Classificação)
                </span>
            <?php endif; ?>
        </div>
    </div>

    <!-- LINHA SUPERIOR: GABARITO OFICIAL + MOTOR DE CORREÇÃO (SUPERVISOR) E GESTÃO DE RECURSOS (RN11) -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">

        <!-- GABARITO OFICIAL E EXECUÇÃO DE CORREÇÃO (EXCLUSIVO SUPERVISOR — RF07 / RN10) -->
        <section class="lg:col-span-6 bg-white border border-slate-200 rounded-xl shadow-sm p-6 space-y-5">
            <div class="flex items-start justify-between gap-2 border-b border-slate-200 pb-3">
                <div>
                    <span class="font-mono-code text-[11px] font-bold text-amber-700">RF07 • RN10 (Exclusivo Supervisor)</span>
                    <h2 class="text-base font-bold text-navy-900">1. Gabarito Oficial — <?= Format::e($provaObjetiva['titulo'] ?? '') ?></h2>
                </div>
                <?php if (!$isSupervisor): ?>
                    <span class="px-2.5 py-1 rounded bg-rose-50 border border-rose-200 text-rose-800 text-[11px] font-bold">
                        🔒 Bloqueado p/ <?= Format::e(Auth::currentProfileLabel()) ?>
                    </span>
                <?php endif; ?>
            </div>

            <form method="POST" action="?tab=gabarito" class="space-y-4">
                <input type="hidden" name="action" value="salvar_gabarito">
                <input type="hidden" name="prova_id" value="<?= $provaObjId ?>">

                <div class="grid grid-cols-5 gap-2.5">
                    <?php for ($q = 1; $q <= $qtdQuestoes; $q++): ?>
                        <?php
                        $gabRow = $gabaritoOficial[$q] ?? null;
                        $altAtual = $gabRow['alternativa_correta'] ?? 'A';
                        $isAnulada = !empty($gabRow['anulada']);
                        ?>
                        <div class="rounded-lg border p-2.5 text-center <?= $isAnulada ? 'border-amber-400 bg-amber-50' : 'border-slate-200 bg-slate-50' ?>">
                            <label for="gab-q-<?= $q ?>" class="block text-xs font-bold text-navy-900 font-mono-code mb-1">
                                Q<?= $q ?>
                            </label>
                            <select
                                id="gab-q-<?= $q ?>"
                                name="gabarito[<?= $q ?>]"
                                class="w-full rounded border border-slate-300 px-2 py-1.5 text-sm font-mono-code font-extrabold text-center bg-white"
                            >
                                <?php foreach (['A', 'B', 'C', 'D', 'E'] as $alt): ?>
                                    <option value="<?= $alt ?>" <?= $altAtual === $alt ? 'selected' : '' ?>><?= $alt ?></option>
                                <?php endforeach; ?>
                            </select>
                            <?php if ($isAnulada): ?>
                                <span class="inline-block mt-1 px-1.5 py-0.5 rounded bg-amber-600 text-white text-[9px] font-bold uppercase">
                                    Anulada (RN11)
                                </span>
                            <?php endif; ?>
                        </div>
                    <?php endfor; ?>
                </div>

                <button
                    type="submit"
                    id="btn-salvar-gabarito"
                    class="w-full py-2 px-4 rounded-lg text-xs font-bold transition cursor-pointer <?= $isSupervisor
                        ? 'bg-slate-800 hover:bg-navy-900 text-white'
                        : 'bg-rose-100 hover:bg-rose-200 text-rose-900 border border-rose-300' ?>"
                >
                    <?= $isSupervisor ? 'Salvar / Atualizar Gabarito Oficial (RN10)' : '🔒 Salvar Gabarito Oficial (Testar Bloqueio RNF01)' ?>
                </button>
            </form>

            <!-- Ações de Processamento de Notas -->
            <div class="pt-4 border-t border-slate-200 space-y-3">
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500">Processamento Oficial de Resultados</h3>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <form method="POST" action="?tab=gabarito">
                        <input type="hidden" name="action" value="executar_correcao">
                        <input type="hidden" name="edital_id" value="<?= $editalId ?>">
                        <button
                            type="submit"
                            id="btn-executar-correcao"
                            class="w-full py-2.5 px-3 rounded-lg text-xs font-bold transition cursor-pointer <?= $isSupervisor
                                ? 'bg-navy-900 hover:bg-navy-800 text-white shadow-sm'
                                : 'bg-rose-100 hover:bg-rose-200 text-rose-900 border border-rose-300' ?>"
                        >
                            <?= $isSupervisor ? '▶ Executar Correção Objetiva (Parcial)' : '🔒 Executar Correção Objetiva (RNF01)' ?>
                        </button>
                    </form>

                    <form method="POST" action="?tab=gabarito">
                        <input type="hidden" name="action" value="consolidar_final">
                        <input type="hidden" name="edital_id" value="<?= $editalId ?>">
                        <button
                            type="submit"
                            id="btn-consolidar-final"
                            class="w-full py-2.5 px-3 rounded-lg text-xs font-bold transition cursor-pointer <?= $isSupervisor
                                ? 'bg-emerald-700 hover:bg-emerald-800 text-white shadow-sm'
                                : 'bg-rose-100 hover:bg-rose-200 text-rose-900 border border-rose-300' ?>"
                        >
                            <?= $isSupervisor ? '★ Consolidar Resultado Final (RN06)' : '🔒 Consolidar Resultado Final (RNF01)' ?>
                        </button>
                    </form>
                </div>

                <p class="text-[11px] text-slate-500 leading-relaxed">
                    • <strong>Executar Correção Objetiva:</strong> gera o <em>Resultado Parcial</em> (apenas notas e situação <code>Habilitado</code>/<code>Eliminado</code> por RN04/RN05, sem classificação).<br>
                    • <strong>Consolidar Resultado Final / Deferir Recurso:</strong> classifica aprovados por cargo/PcD aplicando desempate automático por maior idade (RN06).
                </p>
            </div>
        </section>

        <!-- GESTÃO DE RECURSOS ADMINISTRATIVOS (RF08 / RN11 / RNF03) -->
        <section class="lg:col-span-6 bg-white border border-slate-200 rounded-xl shadow-sm p-6 space-y-4">
            <div class="border-b border-slate-200 pb-3">
                <span class="font-mono-code text-[11px] font-bold text-indigo-700">RF08 • RN11 • RNF03</span>
                <h2 class="text-base font-bold text-navy-900">2. Registro e Julgamento de Recursos</h2>
                <p class="text-xs text-slate-500">Deferimentos atualizam o gabarito ou anulam a questão (ponto para todos os presentes), recalculam notas e consolidam o Resultado Final.</p>
            </div>

            <form method="POST" action="?tab=gabarito" class="space-y-3.5">
                <input type="hidden" name="action" value="registrar_recurso">
                <input type="hidden" name="prova_id" value="<?= $provaObjId ?>">

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label for="rec-questao" class="block text-xs font-semibold text-slate-700 mb-1">Questão Impugnada *</label>
                        <select id="rec-questao" name="numero_questao" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs font-mono-code font-bold bg-white">
                            <?php for ($q = 1; $q <= $qtdQuestoes; $q++): ?>
                                <?php $g = $gabaritoOficial[$q] ?? null; ?>
                                <option value="<?= $q ?>" <?= $q === 5 ? 'selected' : '' ?>>
                                    Questão <?= $q ?> (Atual: <?= !empty($g['anulada']) ? 'ANULADA' : Format::e($g['alternativa_correta'] ?? '—') ?>)
                                </option>
                            <?php endfor; ?>
                        </select>
                    </div>

                    <div class="sm:col-span-2">
                        <label for="rec-candidato" class="block text-xs font-semibold text-slate-700 mb-1">Candidato Requerente (Opcional)</label>
                        <select id="rec-candidato" name="candidato_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs bg-white">
                            <option value="">Recurso de Ofício / Banca Examinadora</option>
                            <?php foreach ($candidatos as $c): ?>
                                <option value="<?= (int) $c['id'] ?>">
                                    <?= Format::e($c['numero_inscricao'] . ' — ' . $c['nome']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div>
                    <label for="rec-arg" class="block text-xs font-semibold text-slate-700 mb-1">Fundamentação do Recurso *</label>
                    <input
                        id="rec-arg"
                        type="text"
                        name="argumentacao"
                        required
                        placeholder="Ex.: Divergência bibliográfica na Questão 5 sobre arquitetura de microsserviços."
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs focus:border-navy-700 focus:outline-none"
                    >
                </div>

                <div>
                    <label for="rec-parecer" class="block text-xs font-semibold text-slate-700 mb-1">Parecer Técnico da Banca Examinadora *</label>
                    <textarea
                        id="rec-parecer"
                        name="parecer_tecnico"
                        rows="2"
                        required
                        placeholder="Ex.: Constatada ambiguidade técnica entre os itens A e E; opina-se pelo deferimento e anulação da questão."
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs focus:border-navy-700 focus:outline-none"
                    ></textarea>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 items-end">
                    <div class="sm:col-span-2">
                        <label for="select-decisao-recurso" class="block text-xs font-semibold text-slate-700 mb-1">Decisão Oficial (RN11) *</label>
                        <select id="select-decisao-recurso" name="decisao" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs font-bold bg-white">
                            <option value="deferido_anular">Deferido — Anular Questão (Ponto para todos os presentes)</option>
                            <option value="deferido_alterar">Deferido — Alterar Gabarito Oficial</option>
                            <option value="indeferido">Indeferido — Manter Gabarito Oficial</option>
                        </select>
                    </div>

                    <div id="wrapper-novo-gabarito" class="hidden">
                        <label for="select-novo-gabarito" class="block text-xs font-bold text-amber-900 mb-1">Novo Gabarito *</label>
                        <select id="select-novo-gabarito" name="novo_gabarito" class="w-full rounded-lg border border-amber-400 bg-amber-50 px-3 py-2 text-xs font-mono-code font-extrabold">
                            <?php foreach (['A', 'B', 'C', 'D', 'E'] as $alt): ?>
                                <option value="<?= $alt ?>"><?= $alt ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <button
                    type="submit"
                    id="btn-registrar-recurso"
                    class="w-full py-2.5 px-4 rounded-lg text-xs font-bold transition cursor-pointer <?= $podeRecursos
                        ? 'bg-indigo-700 hover:bg-indigo-800 text-white shadow-sm'
                        : 'bg-slate-200 text-slate-700' ?>"
                >
                    Registrar Parecer, Recalcular Notas e Gravar Auditoria (RN11 / RNF03)
                </button>
            </form>
        </section>
    </div>

    <!-- QUADRO DE RESULTADOS: RESULTADO PARCIAL (SEM CLASSIFICAÇÃO) OU RESULTADO FINAL (COM CLASSIFICAÇÃO E DESEMPATE RN06) -->
    <?php if (!$finalConsolidado): ?>
        <!-- MODO RESULTADO PARCIAL — SEM CLASSIFICAÇÃO (RF07) -->
        <section class="bg-white border border-sky-200 rounded-xl shadow-sm overflow-hidden">
            <div class="bg-sky-900 text-white px-5 py-3.5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                <div>
                    <h2 class="text-sm font-bold">Resultado Parcial Pós-Correção Objetiva — SEM CLASSIFICAÇÃO (RF07)</h2>
                    <p class="text-xs text-sky-200">Exibe exclusivamente pontuações preliminares e cortes eliminatórios (RN04: 60% Objetiva | RN05: 50% Geral).</p>
                </div>
                <span class="font-mono-code text-xs px-2.5 py-1 rounded bg-sky-950/70">ETAPA PRELIMINAR</span>
            </div>
            <div class="overflow-x-auto table-scroll">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 text-slate-600 uppercase border-b border-slate-200">
                        <tr>
                            <th class="px-4 py-3">Inscrição</th>
                            <th class="px-4 py-3">Candidato / Cargo</th>
                            <th class="px-4 py-3 text-center">Acertos Obj.</th>
                            <th class="px-4 py-3 text-center">Nota Obj. (%)</th>
                            <th class="px-4 py-3 text-center">Nota Prática</th>
                            <th class="px-4 py-3 text-center">Nota Total (%)</th>
                            <th class="px-4 py-3">Status Parcial</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php foreach ($candidatos as $c): ?>
                            <?php $elim = ($c['status_concurso'] === 'eliminado'); ?>
                            <tr class="hover:bg-slate-50">
                                <td class="px-4 py-3 font-mono-code font-bold text-navy-800"><?= Format::e($c['numero_inscricao']) ?></td>
                                <td class="px-4 py-3">
                                    <strong class="block text-slate-900"><?= Format::e($c['nome']) ?></strong>
                                    <span class="text-slate-500"><?= Format::e($c['cargo_nome']) ?> — <?= Format::e($c['cargo_localidade']) ?></span>
                                </td>
                                <td class="px-4 py-3 text-center font-mono-code"><?= $c['presenca'] === 'ausente' ? '—' : (int) $c['acertos_objetiva'] . '/' . $qtdQuestoes ?></td>
                                <td class="px-4 py-3 text-center font-mono-code">
                                    <?= $c['presenca'] === 'ausente' ? '—' : Format::score((float) $c['nota_objetiva']) . ' (' . Format::score((float) $c['percentual_objetiva'], 0) . '%)' ?>
                                </td>
                                <td class="px-4 py-3 text-center font-mono-code"><?= Format::score($c['nota_pratica'] !== null ? (float) $c['nota_pratica'] : null) ?></td>
                                <td class="px-4 py-3 text-center font-mono-code font-bold text-navy-900">
                                    <?= $c['presenca'] === 'ausente' ? '—' : Format::score((float) $c['nota_final']) . ' (' . Format::score((float) $c['percentual_geral'], 1) . '%)' ?>
                                </td>
                                <td class="px-4 py-3">
                                    <span class="px-2 py-0.5 rounded font-bold uppercase text-[10px] <?= $elim ? 'bg-rose-100 text-rose-800' : 'bg-sky-100 text-sky-800' ?>">
                                        <?= $elim ? 'Eliminado' : 'Habilitado' ?>
                                    </span>
                                    <?php if ($c['motivo_eliminacao']): ?>
                                        <span class="block text-[11px] text-rose-700 mt-0.5"><?= Format::e($c['motivo_eliminacao']) ?></span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
    <?php else: ?>
        <!-- MODO RESULTADO FINAL CONSOLIDADO COM CLASSIFICAÇÃO E DESEMPATE POR IDADE (RF08 / RN06) -->
        <section class="bg-white border border-emerald-200 rounded-xl shadow-sm overflow-hidden">
            <div class="bg-navy-900 text-white px-5 py-3.5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                <div>
                    <h2 class="text-sm font-bold">Resultado Final Consolidado — Classificação Oficial e Desempate por Idade (RN06)</h2>
                    <p class="text-xs text-slate-300">Ordenação oficial por Cargo/Localidade: Maior Nota Final → Maior Idade (Data de Nascimento — RN06).</p>
                </div>
                <span class="font-mono-code text-xs px-2.5 py-1 rounded bg-emerald-600 text-white font-bold">HOMOLOGADO</span>
            </div>

            <div class="p-5 space-y-6">
                <?php foreach ($resultadoPorCargo as $bloco): ?>
                    <?php $cg = $bloco['cargo']; ?>
                    <div class="border border-slate-200 rounded-lg overflow-hidden">
                        <div class="bg-slate-100 px-4 py-2.5 flex flex-wrap items-center justify-between gap-2 border-b border-slate-200">
                            <strong class="text-xs sm:text-sm font-bold text-navy-900">
                                <?= Format::e($cg['nome'] . ' — ' . $cg['localidade']) ?>
                            </strong>
                            <span class="text-xs font-mono-code text-slate-600">
                                <?= (int) $cg['vagas_totais'] ?> Vagas Totais • <?= (int) $cg['vagas_pcd'] ?> Vaga(s) PcD
                            </span>
                        </div>

                        <div class="overflow-x-auto table-scroll">
                            <table class="w-full text-left text-xs">
                                <thead class="bg-slate-50 text-slate-600 uppercase border-b border-slate-200">
                                    <tr>
                                        <th class="px-4 py-2.5">Classificação</th>
                                        <th class="px-4 py-2.5">Candidato / Nascimento</th>
                                        <th class="px-4 py-2.5 text-center">Objetiva</th>
                                        <th class="px-4 py-2.5 text-center">Prática</th>
                                        <th class="px-4 py-2.5 text-center">Nota Final</th>
                                        <th class="px-4 py-2.5">Situação / Critério de Desempate (RN06)</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    <?php foreach ($bloco['classificados'] as $c): ?>
                                        <tr class="bg-emerald-50/20 hover:bg-emerald-50/50">
                                            <td class="px-4 py-3 font-mono-code font-extrabold text-navy-900">
                                                <?= (int) $c['classificacao_geral'] ?>º Geral
                                                <?php if ($c['classificacao_pcd']): ?>
                                                    <span class="block text-[10px] text-indigo-700"><?= (int) $c['classificacao_pcd'] ?>º PcD</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="px-4 py-3">
                                                <strong class="block text-slate-900"><?= Format::e($c['nome']) ?></strong>
                                                <span class="font-mono-code text-[11px] text-slate-500">
                                                    <?= Format::e($c['numero_inscricao']) ?> • Nasc.: <?= Format::dateBr($c['data_nascimento']) ?> (<?= Format::ageInYears($c['data_nascimento']) ?> anos)
                                                </span>
                                            </td>
                                            <td class="px-4 py-3 text-center font-mono-code"><?= Format::score((float) $c['nota_objetiva']) ?></td>
                                            <td class="px-4 py-3 text-center font-mono-code"><?= Format::score((float) $c['nota_pratica']) ?></td>
                                            <td class="px-4 py-3 text-center font-mono-code font-extrabold text-sm text-emerald-800"><?= Format::score((float) $c['nota_final']) ?></td>
                                            <td class="px-4 py-3">
                                                <div class="flex flex-wrap items-center gap-1.5">
                                                    <span class="px-2 py-0.5 rounded bg-emerald-100 text-emerald-800 border border-emerald-200 font-bold uppercase text-[10px]">
                                                        Aprovado
                                                    </span>
                                                    <?php if ((int) $c['pcd'] === 1): ?>
                                                        <span class="px-2 py-0.5 rounded bg-indigo-100 text-indigo-800 border border-indigo-200 font-bold text-[10px]">PcD</span>
                                                    <?php endif; ?>
                                                </div>
                                                <?php if (!empty($c['criterio_desempate'])): ?>
                                                    <span class="block text-[11px] font-semibold text-amber-800 mt-0.5">
                                                        ⚖ <?= Format::e($c['criterio_desempate']) ?>
                                                    </span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>

                                    <?php foreach ($bloco['eliminados'] as $c): ?>
                                        <tr class="bg-rose-50/20 text-slate-600">
                                            <td class="px-4 py-2.5 font-mono-code text-rose-700 font-semibold">—</td>
                                            <td class="px-4 py-2.5">
                                                <strong class="block text-slate-800"><?= Format::e($c['nome']) ?></strong>
                                                <span class="font-mono-code text-[11px] text-slate-500"><?= Format::e($c['numero_inscricao']) ?></span>
                                            </td>
                                            <td class="px-4 py-2.5 text-center font-mono-code"><?= $c['presenca'] === 'ausente' ? '—' : Format::score((float) $c['nota_objetiva']) ?></td>
                                            <td class="px-4 py-2.5 text-center font-mono-code"><?= $c['presenca'] === 'ausente' ? '—' : Format::score((float) $c['nota_pratica']) ?></td>
                                            <td class="px-4 py-2.5 text-center font-mono-code"><?= $c['presenca'] === 'ausente' ? '—' : Format::score((float) $c['nota_final']) ?></td>
                                            <td class="px-4 py-2.5">
                                                <span class="px-2 py-0.5 rounded bg-rose-100 text-rose-800 border border-rose-200 font-bold uppercase text-[10px]">
                                                    Eliminado
                                                </span>
                                                <span class="block text-[11px] text-rose-700 mt-0.5"><?= Format::e($c['motivo_eliminacao']) ?></span>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>

    <!-- HISTÓRICO DE RECURSOS + LOG DE AUDITORIA VISÍVEL (RNF03) -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">

        <!-- Histórico de Recursos -->
        <section class="lg:col-span-5 bg-white border border-slate-200 rounded-xl shadow-sm overflow-hidden">
            <div class="px-5 py-3.5 border-b border-slate-200 flex items-center justify-between">
                <h2 class="text-sm font-bold text-navy-900">Pareceres de Recursos (RN11)</h2>
                <span class="font-mono-code text-xs text-slate-500"><?= count($recursos) ?> registro(s)</span>
            </div>
            <div class="p-4 space-y-3 max-h-96 overflow-y-auto table-scroll">
                <?php foreach ($recursos as $rec): ?>
                    <?php
                    $isDef = str_starts_with((string) $rec['decisao'], 'deferido');
                    $labelDecisao = match ($rec['decisao']) {
                        'deferido_anular' => 'Deferido (Questão Anulada)',
                        'deferido_alterar' => 'Deferido (Gabarito → ' . $rec['novo_gabarito'] . ')',
                        default => 'Indeferido',
                    };
                    ?>
                    <div class="border border-slate-200 rounded-lg p-3 text-xs space-y-1.5 bg-slate-50/60">
                        <div class="flex items-center justify-between gap-2">
                            <strong class="font-mono-code text-navy-900">Questão <?= (int) $rec['numero_questao'] ?></strong>
                            <span class="px-2 py-0.5 rounded font-bold uppercase text-[10px] <?= $isDef ? 'bg-emerald-100 text-emerald-800 border border-emerald-200' : 'bg-rose-100 text-rose-800 border border-rose-200' ?>">
                                <?= Format::e($labelDecisao) ?>
                            </span>
                        </div>
                        <p class="text-slate-700"><strong>Pedido:</strong> <?= Format::e($rec['argumentacao']) ?></p>
                        <p class="text-slate-600"><strong>Parecer:</strong> <?= Format::e($rec['parecer_tecnico']) ?></p>
                        <p class="text-[11px] text-slate-400 font-mono-code">
                            Por <?= Format::e($rec['avaliado_por']) ?> em <?= Format::dateTimeBr($rec['avaliado_em']) ?>
                        </p>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>

        <!-- Tabela Visível de Log de Auditoria (RNF03) -->
        <section class="lg:col-span-7 bg-white border border-slate-200 rounded-xl shadow-sm overflow-hidden">
            <div class="px-5 py-3.5 border-b border-slate-200 flex items-center justify-between">
                <div>
                    <h2 class="text-sm font-bold text-navy-900">Trilha Imutável de Auditoria (RNF03)</h2>
                    <p class="text-xs text-slate-500">Registro cronológico de perfil, data/hora, ação e impacto de negócio.</p>
                </div>
                <span class="font-mono-code text-xs px-2 py-0.5 rounded bg-navy-900 text-white font-semibold">RNF03</span>
            </div>

            <div class="overflow-x-auto max-h-96 overflow-y-auto table-scroll">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 text-slate-600 uppercase border-b border-slate-200 sticky top-0">
                        <tr>
                            <th class="px-3.5 py-2.5">Data / Hora</th>
                            <th class="px-3.5 py-2.5">Perfil Responsável</th>
                            <th class="px-3.5 py-2.5">Ação / Entidade</th>
                            <th class="px-3.5 py-2.5">Detalhes Auditados</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php foreach ($auditoria as $log): ?>
                            <tr class="hover:bg-slate-50">
                                <td class="px-3.5 py-2.5 font-mono-code text-[11px] whitespace-nowrap text-slate-600">
                                    <?= Format::dateTimeBr($log['criado_em']) ?>
                                </td>
                                <td class="px-3.5 py-2.5 font-semibold text-navy-900 whitespace-nowrap">
                                    <?= Format::e($log['perfil']) ?>
                                </td>
                                <td class="px-3.5 py-2.5">
                                    <span class="font-mono-code font-bold text-[10px] px-1.5 py-0.5 rounded bg-slate-100 text-slate-800 block w-fit">
                                        <?= Format::e($log['acao']) ?>
                                    </span>
                                    <span class="text-[11px] text-slate-500"><?= Format::e($log['entidade']) ?></span>
                                </td>
                                <td class="px-3.5 py-2.5 text-slate-700 leading-snug">
                                    <?= Format::e($log['detalhes']) ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</div>
