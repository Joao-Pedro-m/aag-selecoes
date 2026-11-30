<?php

declare(strict_types=1);

use App\Support\Auth;
use App\Support\Format;

$podeLancar = Auth::canPerform('manage_frequencia');
$qtdQuestoes = (int) ($provaObjetiva['qtd_questoes'] ?? 5);
$provaObjId = (int) ($provaObjetiva['id'] ?? 1);
$provaPratId = $provaPratica ? (int) $provaPratica['id'] : null;
?>
<div class="space-y-6">
    <!-- Cabeçalho do Módulo -->
    <div class="bg-white border border-slate-200 rounded-xl p-5 shadow-sm flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <div class="flex items-center gap-2">
                <span class="font-mono-code text-xs font-bold px-2 py-0.5 rounded bg-navy-900 text-white">RF06 • RN03</span>
                <h1 class="text-lg font-extrabold text-navy-900">Registro de Frequência, Cartão-Resposta e Nota Prática</h1>
            </div>
            <p class="text-xs text-slate-600 mt-1">
                Módulo operacional do <strong>Departamento de Resultados</strong>. Candidatos marcados como <strong>Ausentes</strong> têm respostas bloqueadas e são eliminados automaticamente (RF06).
            </p>
        </div>

        <?php if (!$podeLancar): ?>
            <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-amber-50 border border-amber-300 text-amber-900 text-xs font-semibold">
                🔒 Modo Supervisão: lançamento exclusivo do Depto. de Resultados (RNF01)
            </span>
        <?php endif; ?>
    </div>

    <!-- Lista de Cartões-Resposta por Candidato -->
    <div class="space-y-4">
        <?php foreach ($candidatos as $c): ?>
            <?php
            $cid = (int) $c['id'];
            $isAusente = ($c['presenca'] === 'ausente');
            $respostasCand = $respostasPorCandidato[$cid] ?? [];
            ?>
            <form method="POST" action="?tab=frequencia" class="bg-white border border-slate-200 rounded-xl shadow-sm p-5 space-y-4">
                <input type="hidden" name="action" value="salvar_frequencia_respostas">
                <input type="hidden" name="candidato_id" value="<?= $cid ?>">
                <input type="hidden" name="prova_objetiva_id" value="<?= $provaObjId ?>">
                <?php if ($provaPratId): ?>
                    <input type="hidden" name="prova_pratica_id" value="<?= $provaPratId ?>">
                <?php endif; ?>

                <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3 border-b border-slate-100 pb-3">
                    <div class="flex flex-wrap items-center gap-2.5">
                        <span class="font-mono-code text-xs font-bold px-2.5 py-1 rounded bg-slate-100 text-navy-900">
                            <?= Format::e($c['numero_inscricao']) ?>
                        </span>
                        <strong class="text-sm font-bold text-slate-900"><?= Format::e($c['nome']) ?></strong>
                        <span class="text-xs text-slate-500 font-mono-code">(<?= Format::maskCpf($c['cpf']) ?>)</span>
                        <span class="text-xs text-slate-500">• <?= Format::e($c['cargo_nome']) ?></span>
                        <?php if ((int) $c['pcd'] === 1): ?>
                            <span class="px-2 py-0.5 rounded bg-indigo-100 text-indigo-800 font-bold text-[10px]">PcD</span>
                        <?php endif; ?>
                    </div>

                    <!-- Seletor de Frequência (Presente / Ausente) -->
                    <div class="flex items-center gap-3">
                        <label for="pres-<?= $cid ?>" class="text-xs font-bold text-slate-700">Frequência (RF06):</label>
                        <select
                            id="pres-<?= $cid ?>"
                            name="presenca"
                            data-presenca-select="<?= $cid ?>"
                            class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-bold bg-white focus:border-navy-700 focus:outline-none"
                        >
                            <option value="presente" <?= !$isAusente ? 'selected' : '' ?>>✓ Presente em Sala</option>
                            <option value="ausente" <?= $isAusente ? 'selected' : '' ?>>✕ Ausente (Elimina Candidato)</option>
                        </select>
                    </div>
                </div>

                <!-- Aviso de Ausência Automática -->
                <div id="aviso-ausente-<?= $cid ?>" class="<?= $isAusente ? '' : 'hidden' ?> rounded-lg bg-rose-50 border border-rose-200 px-3.5 py-2 text-xs text-rose-900 font-medium">
                    Candidato marcado como <strong>Ausente</strong>: leitura óptica de questões e nota prática bloqueadas, resultando em eliminação automática (RF06).
                </div>

                <!-- Grade de Questões Objetivas (A–E) + Nota Final da Prova Prática (RN03) -->
                <div id="inputs-cand-<?= $cid ?>" class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-end">
                    <div class="lg:col-span-8">
                        <span class="block text-xs font-bold text-slate-700 mb-2">
                            Cartão-Resposta — <?= Format::e($provaObjetiva['titulo'] ?? 'Prova Objetiva') ?> (Alternativas A a E):
                        </span>
                        <div class="grid grid-cols-5 gap-2">
                            <?php for ($q = 1; $q <= $qtdQuestoes; $q++): ?>
                                <?php $marcada = $respostasCand[$q] ?? ''; ?>
                                <div class="bg-slate-50 border border-slate-200 rounded-lg p-2 text-center">
                                    <label for="resp-<?= $cid ?>-<?= $q ?>" class="block text-[11px] font-bold text-slate-500 mb-1 font-mono-code">Q<?= $q ?></label>
                                    <select
                                        id="resp-<?= $cid ?>-<?= $q ?>"
                                        name="respostas[<?= $q ?>]"
                                        class="w-full rounded border border-slate-300 px-1.5 py-1 text-xs font-mono-code font-bold text-center bg-white"
                                    >
                                        <option value="">—</option>
                                        <?php foreach (['A', 'B', 'C', 'D', 'E'] as $alt): ?>
                                            <option value="<?= $alt ?>" <?= $marcada === $alt ? 'selected' : '' ?>><?= $alt ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            <?php endfor; ?>
                        </div>
                    </div>

                    <div class="lg:col-span-2">
                        <label for="prat-<?= $cid ?>" class="block text-xs font-bold text-slate-700 mb-1">
                            Nota Prática (RN03)
                        </label>
                        <input
                            id="prat-<?= $cid ?>"
                            type="number"
                            step="0.1"
                            min="0"
                            max="10"
                            name="nota_pratica"
                            value="<?= $c['nota_pratica'] !== null ? Format::e((string) $c['nota_pratica']) : '' ?>"
                            placeholder="0,0 a 10,0"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs font-mono-code font-bold bg-white"
                        >
                        <span class="block text-[10px] text-slate-400 mt-0.5">Apenas nota final (0–10)</span>
                    </div>

                    <div class="lg:col-span-2">
                        <button
                            type="submit"
                            class="w-full py-2 px-3 rounded-lg text-xs font-bold transition cursor-pointer <?= $podeLancar
                                ? 'bg-navy-900 hover:bg-navy-800 text-white shadow-sm'
                                : 'bg-slate-200 hover:bg-rose-100 text-slate-700 border border-slate-300' ?>"
                        >
                            <?= $podeLancar ? 'Salvar Registro' : '🔒 Salvar (RNF01)' ?>
                        </button>
                    </div>
                </div>
            </form>
        <?php endforeach; ?>
    </div>
</div>
