<?php

declare(strict_types=1);

use App\Support\Auth;
use App\Support\Format;

$podeEditar = Auth::canPerform('manage_editais');
?>
<div class="space-y-6">
    <!-- Cabeçalho do Módulo -->
    <div class="bg-white border border-slate-200 rounded-xl p-5 shadow-sm flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <div class="flex items-center gap-2">
                <span class="font-mono-code text-xs font-bold px-2 py-0.5 rounded bg-navy-900 text-white">RF01 • RF02 • RF03</span>
                <h1 class="text-lg font-extrabold text-navy-900">Gestão de Editais, Cargos e Provas</h1>
            </div>
            <p class="text-xs text-slate-600 mt-1">
                Módulo operacional do <strong>Departamento de Seleção</strong>. Separação obrigatória de vagas Totais vs. PcD (RN09) e tratamento especial de Prova Prática (RN03).
            </p>
        </div>

        <?php if (!$podeEditar): ?>
            <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-amber-50 border border-amber-300 text-amber-900 text-xs font-semibold">
                🔒 Modo Supervisão: escrita exclusiva do Depto. de Seleção (RNF01)
            </span>
        <?php endif; ?>
    </div>

    <!-- Grid: Listagens e Formulários -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        <!-- COLUNA 1: EDITAIS (RF01) -->
        <section class="bg-white border border-slate-200 rounded-xl shadow-sm flex flex-col">
            <div class="px-5 py-4 border-b border-slate-200">
                <span class="text-[11px] font-mono-code font-bold text-sky-700">RF01 • RN05</span>
                <h2 class="text-sm font-bold text-navy-900">1. Editais Publicados</h2>
            </div>

            <div class="p-5 space-y-3 flex-1">
                <?php foreach ($editais as $ed): ?>
                    <div class="border border-slate-200 rounded-lg p-3.5 bg-slate-50/70 space-y-1 text-xs">
                        <div class="flex items-center justify-between">
                            <span class="font-mono-code font-bold text-navy-900">Edital <?= Format::e($ed['codigo']) ?></span>
                            <span class="px-2 py-0.5 rounded bg-emerald-100 text-emerald-800 font-bold uppercase text-[10px]">
                                <?= Format::e($ed['status']) ?>
                            </span>
                        </div>
                        <p class="font-semibold text-slate-800"><?= Format::e($ed['titulo']) ?></p>
                        <p class="text-slate-500">Taxa: <strong><?= Format::brl((float) $ed['taxa_inscricao']) ?></strong> • Corte Geral: <strong><?= Format::score((float) $ed['minimo_geral_percentual'], 0) ?>%</strong></p>
                        <p class="text-slate-500 font-mono-code text-[11px]">
                            Inscrições: <?= Format::dateBr($ed['data_abertura']) ?> a <?= Format::dateBr($ed['data_encerramento']) ?>
                        </p>
                    </div>
                <?php endforeach; ?>

                <form method="POST" action="?tab=editais" class="pt-3 border-t border-slate-200 space-y-3">
                    <input type="hidden" name="action" value="criar_edital">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500">Novo Edital (RF01)</h3>

                    <div class="grid grid-cols-2 gap-2.5">
                        <div>
                            <label for="ed-codigo" class="block text-xs font-semibold text-slate-700 mb-1">Código</label>
                            <input id="ed-codigo" type="text" name="codigo" placeholder="02/2026" required class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-xs focus:border-navy-700 focus:outline-none">
                        </div>
                        <div>
                            <label for="ed-taxa" class="block text-xs font-semibold text-slate-700 mb-1">Taxa (R$)</label>
                            <input id="ed-taxa" type="number" step="0.01" name="taxa_inscricao" value="110.00" required class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-xs focus:border-navy-700 focus:outline-none">
                        </div>
                    </div>

                    <div>
                        <label for="ed-titulo" class="block text-xs font-semibold text-slate-700 mb-1">Título Oficial</label>
                        <input id="ed-titulo" type="text" name="titulo" placeholder="Edital nº 02/2026 — Controladoria DF" required class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-xs focus:border-navy-700 focus:outline-none">
                    </div>

                    <div>
                        <label for="ed-orgao" class="block text-xs font-semibold text-slate-700 mb-1">Órgão Demandante</label>
                        <input id="ed-orgao" type="text" name="orgao" placeholder="Governo do Distrito Federal" required class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-xs focus:border-navy-700 focus:outline-none">
                    </div>

                    <div class="grid grid-cols-3 gap-2">
                        <div>
                            <label for="ed-min" class="block text-[11px] font-semibold text-slate-700 mb-1">Mín. Geral %</label>
                            <input id="ed-min" type="number" name="minimo_geral_percentual" value="50" min="0" max="100" required class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs">
                        </div>
                        <div>
                            <label for="ed-enc" class="block text-[11px] font-semibold text-slate-700 mb-1">Fim Inscr.</label>
                            <input id="ed-enc" type="date" name="data_encerramento" value="2026-06-30" required class="w-full rounded-lg border border-slate-300 px-2 py-1.5 text-xs">
                        </div>
                        <div>
                            <label for="ed-prv" class="block text-[11px] font-semibold text-slate-700 mb-1">Data Prova</label>
                            <input id="ed-prv" type="date" name="data_prova" value="2026-08-16" required class="w-full rounded-lg border border-slate-300 px-2 py-1.5 text-xs">
                        </div>
                    </div>

                    <button
                        type="submit"
                        class="w-full py-2 px-3 rounded-lg text-xs font-bold transition cursor-pointer <?= $podeEditar
                            ? 'bg-navy-900 hover:bg-navy-800 text-white'
                            : 'bg-slate-200 hover:bg-rose-100 text-slate-700 border border-slate-300' ?>"
                    >
                        <?= $podeEditar ? 'Publicar Novo Edital' : '🔒 Publicar Edital (Testar RNF01)' ?>
                    </button>
                </form>
            </div>
        </section>

        <!-- COLUNA 2: CARGOS E LOCALIDADES (RF02 / RN09) -->
        <section class="bg-white border border-slate-200 rounded-xl shadow-sm flex flex-col">
            <div class="px-5 py-4 border-b border-slate-200">
                <span class="text-[11px] font-mono-code font-bold text-indigo-700">RF02 • RN09</span>
                <h2 class="text-sm font-bold text-navy-900">2. Cargos, Localidades e Vagas PcD</h2>
            </div>

            <div class="p-5 space-y-3 flex-1">
                <?php foreach ($cargos as $cg): ?>
                    <div class="border border-slate-200 rounded-lg p-3.5 bg-slate-50/70 text-xs space-y-1">
                        <div class="flex items-center justify-between">
                            <strong class="text-slate-900 font-bold"><?= Format::e($cg['nome']) ?></strong>
                            <span class="font-mono-code text-[11px] text-slate-500">Edital <?= Format::e($cg['edital_codigo']) ?></span>
                        </div>
                        <p class="text-slate-600">Localidade: <strong><?= Format::e($cg['localidade']) ?></strong> • Remuneração: <?= Format::brl((float) $cg['salario']) ?></p>
                        <div class="flex items-center gap-2 pt-1">
                            <span class="px-2 py-0.5 rounded bg-navy-900 text-white font-mono-code font-semibold text-[11px]">
                                <?= (int) $cg['vagas_totais'] ?> Vagas Totais
                            </span>
                            <span class="px-2 py-0.5 rounded bg-indigo-100 text-indigo-800 font-mono-code font-semibold text-[11px]">
                                <?= (int) $cg['vagas_pcd'] ?> Reserva PcD
                            </span>
                        </div>
                    </div>
                <?php endforeach; ?>

                <form method="POST" action="?tab=editais" class="pt-3 border-t border-slate-200 space-y-3">
                    <input type="hidden" name="action" value="criar_cargo">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500">Cadastrar Cargo / Localidade (RN09)</h3>

                    <div>
                        <label for="cg-edital" class="block text-xs font-semibold text-slate-700 mb-1">Edital Vinculado</label>
                        <select id="cg-edital" name="edital_id" class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-xs bg-white">
                            <?php foreach ($editais as $ed): ?>
                                <option value="<?= (int) $ed['id'] ?>"><?= Format::e($ed['codigo'] . ' — ' . $ed['titulo']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="grid grid-cols-2 gap-2.5">
                        <div>
                            <label for="cg-nome" class="block text-xs font-semibold text-slate-700 mb-1">Cargo</label>
                            <input id="cg-nome" type="text" name="nome" placeholder="Especialista em Segurança" required class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-xs">
                        </div>
                        <div>
                            <label for="cg-loc" class="block text-xs font-semibold text-slate-700 mb-1">Localidade</label>
                            <input id="cg-loc" type="text" name="localidade" placeholder="Plano Piloto/DF" required class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-xs">
                        </div>
                    </div>

                    <div class="grid grid-cols-3 gap-2">
                        <div>
                            <label for="cg-tot" class="block text-[11px] font-semibold text-slate-700 mb-1">Vagas Totais</label>
                            <input id="cg-tot" type="number" name="vagas_totais" min="1" value="4" required class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs">
                        </div>
                        <div>
                            <label for="cg-pcd" class="block text-[11px] font-semibold text-slate-700 mb-1">Vagas PcD</label>
                            <input id="cg-pcd" type="number" name="vagas_pcd" min="0" value="1" required class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs">
                        </div>
                        <div>
                            <label for="cg-sal" class="block text-[11px] font-semibold text-slate-700 mb-1">Salário (R$)</label>
                            <input id="cg-sal" type="number" step="0.01" name="salario" value="7200.00" class="w-full rounded-lg border border-slate-300 px-2 py-1.5 text-xs">
                        </div>
                    </div>

                    <button
                        type="submit"
                        class="w-full py-2 px-3 rounded-lg text-xs font-bold transition cursor-pointer <?= $podeEditar
                            ? 'bg-navy-900 hover:bg-navy-800 text-white'
                            : 'bg-slate-200 hover:bg-rose-100 text-slate-700 border border-slate-300' ?>"
                    >
                        <?= $podeEditar ? 'Adicionar Cargo (RN09)' : '🔒 Adicionar Cargo (Testar RNF01)' ?>
                    </button>
                </form>
            </div>
        </section>

        <!-- COLUNA 3: PROVAS CONFIGURADAS (RF03 / RN03) -->
        <section class="bg-white border border-slate-200 rounded-xl shadow-sm flex flex-col">
            <div class="px-5 py-4 border-b border-slate-200">
                <span class="text-[11px] font-mono-code font-bold text-amber-700">RF03 • RN03 • RN04</span>
                <h2 class="text-sm font-bold text-navy-900">3. Configuração de Provas</h2>
            </div>

            <div class="p-5 space-y-3 flex-1">
                <?php foreach ($provas as $prv): ?>
                    <div class="border border-slate-200 rounded-lg p-3.5 bg-slate-50/70 text-xs space-y-1">
                        <div class="flex items-center justify-between gap-2">
                            <strong class="text-slate-900 font-bold"><?= Format::e($prv['titulo']) ?></strong>
                            <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase <?= $prv['tipo'] === 'objetiva' ? 'bg-sky-100 text-sky-800' : 'bg-amber-100 text-amber-800' ?>">
                                <?= $prv['tipo'] === 'objetiva' ? 'Objetiva' : 'Prática' ?>
                            </span>
                        </div>
                        <?php if ($prv['tipo'] === 'objetiva'): ?>
                            <p class="text-slate-600">
                                <?= (int) $prv['qtd_questoes'] ?> questões (A–E) • Peso <?= Format::score((float) $prv['peso'], 0) ?> • Mínimo <?= Format::score((float) $prv['minimo_aprovacao_percentual'], 0) ?>%
                            </p>
                        <?php else: ?>
                            <p class="text-amber-900 font-medium">
                                RN03: Sem questões/gabarito — armazena apenas a nota final.
                            </p>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>

                <form method="POST" action="?tab=editais" class="pt-3 border-t border-slate-200 space-y-3">
                    <input type="hidden" name="action" value="criar_prova">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500">Nova Prova no Edital (RF03)</h3>

                    <div>
                        <label for="prv-edital" class="block text-xs font-semibold text-slate-700 mb-1">Edital</label>
                        <select id="prv-edital" name="edital_id" class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-xs bg-white">
                            <?php foreach ($editais as $ed): ?>
                                <option value="<?= (int) $ed['id'] ?>"><?= Format::e($ed['codigo'] . ' — ' . $ed['titulo']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div>
                        <label for="prv-titulo" class="block text-xs font-semibold text-slate-700 mb-1">Título da Etapa</label>
                        <input id="prv-titulo" type="text" name="titulo" placeholder="Ex.: Prova Discursiva / Prática de Redes" required class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-xs">
                    </div>

                    <div class="grid grid-cols-2 gap-2.5">
                        <div>
                            <label for="select-tipo-prova" class="block text-xs font-semibold text-slate-700 mb-1">Tipo de Prova</label>
                            <select id="select-tipo-prova" name="tipo" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs bg-white font-semibold">
                                <option value="objetiva">Objetiva (Múltipla Escolha)</option>
                                <option value="pratica">Prática (Nota Final — RN03)</option>
                            </select>
                        </div>
                        <div>
                            <label for="select-carater-prova" class="block text-xs font-semibold text-slate-700 mb-1">Caráter</label>
                            <select id="select-carater-prova" name="carater" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs bg-white">
                                <option value="eliminatoria">Eliminatória</option>
                                <option value="classificatoria">Classificatória</option>
                                <option value="eliminatoria_classificatoria">Eliminatória e Classificatória</option>
                            </select>
                        </div>
                    </div>

                    <!-- Campos exclusivos de Prova Objetiva -->
                    <div id="campos-prova-objetiva" class="grid grid-cols-3 gap-2">
                        <div>
                            <label for="prv-qtd" class="block text-[11px] font-semibold text-slate-700 mb-1">Nº Questões</label>
                            <input id="prv-qtd" type="number" name="qtd_questoes" min="1" max="100" value="5" required class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs">
                        </div>
                        <div>
                            <label for="prv-peso" class="block text-[11px] font-semibold text-slate-700 mb-1">Peso</label>
                            <input id="prv-peso" type="number" step="0.5" name="peso" value="2" required class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs">
                        </div>
                        <div>
                            <label for="prv-min" class="block text-[11px] font-semibold text-slate-700 mb-1">Mínimo %</label>
                            <input id="prv-min" type="number" name="minimo_aprovacao_percentual" value="60" min="0" max="100" required class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs">
                        </div>
                    </div>

                    <!-- Aviso dinâmico RN03 ao selecionar Prova Prática -->
                    <div id="aviso-prova-pratica" class="hidden rounded-lg border border-amber-300 bg-amber-50 p-3 text-xs text-amber-950 space-y-1">
                        <strong class="block font-bold">Regra de Negócio RN03 Ativada:</strong>
                        <p>Provas do tipo <strong>Prática</strong> não possuem intervalo de questões nem gabarito informatizado. O sistema registrará exclusivamente a <strong>nota final</strong> atribuída pela banca avaliadora.</p>
                    </div>

                    <button
                        type="submit"
                        class="w-full py-2 px-3 rounded-lg text-xs font-bold transition cursor-pointer <?= $podeEditar
                            ? 'bg-navy-900 hover:bg-navy-800 text-white'
                            : 'bg-slate-200 hover:bg-rose-100 text-slate-700 border border-slate-300' ?>"
                    >
                        <?= $podeEditar ? 'Salvar Configuração de Prova' : '🔒 Salvar Prova (Testar RNF01)' ?>
                    </button>
                </form>
            </div>
        </section>
    </div>
</div>
