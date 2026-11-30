<?php

declare(strict_types=1);

use App\Support\Auth;
use App\Support\Format;

$liberadoRn07 = Auth::isPostRegistrationReleased();
$liberadoRn08 = Auth::isPostExamReleased();

$documentos = [
    'cartao' => ['titulo' => 'Cartão de Confirmação', 'regra' => 'RN07', 'liberado' => $liberadoRn07],
    'concorrencia' => ['titulo' => 'Relação Candidato/Vaga & Locais', 'regra' => 'RN07', 'liberado' => $liberadoRn07],
    'gabarito' => ['titulo' => 'Gabarito Oficial', 'regra' => 'RN08', 'liberado' => $liberadoRn08],
    'parcial' => ['titulo' => 'Resultado Parcial (Sem Classif.)', 'regra' => 'RN08', 'liberado' => $liberadoRn08],
    'final' => ['titulo' => 'Resultado Final (Com Classif.)', 'regra' => 'RN08', 'liberado' => $liberadoRn08],
];

if (!array_key_exists($docSelecionado, $documentos)) {
    $docSelecionado = 'cartao';
}
$docMeta = $documentos[$docSelecionado];
$qtdQuestoes = (int) ($provaObjetiva['qtd_questoes'] ?? 5);
?>
<div class="space-y-6">
    <!-- Cabeçalho e Busca do Portal do Candidato (Oculto na impressão — RNF05) -->
    <section class="bg-white border border-slate-200 rounded-xl p-6 shadow-sm space-y-5 no-print">
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
            <div>
                <div class="flex items-center gap-2">
                    <span class="font-mono-code text-xs font-bold px-2 py-0.5 rounded bg-navy-900 text-white">RF09 • RN07 • RN08 • RNF05</span>
                    <h1 class="text-lg font-extrabold text-navy-900">Portal Público do Candidato e Emissão Oficial</h1>
                </div>
                <p class="text-xs text-slate-600 mt-1">
                    Consulte por <strong>Número de Inscrição</strong> ou <strong>CPF</strong> e emita documentos padronizados para impressão A4 (<code class="font-mono-code">window.print()</code>).
                </p>
            </div>

            <!-- Barra de Busca -->
            <form method="GET" action="" class="flex flex-wrap sm:flex-nowrap items-center gap-2">
                <input type="hidden" name="tab" value="portal">
                <input type="hidden" name="doc" value="<?= Format::e($docSelecionado) ?>">
                <input
                    type="text"
                    name="busca"
                    value="<?= Format::e($buscaTermo) ?>"
                    placeholder="Ex.: AAG-2026-0002 ou CPF..."
                    aria-label="Buscar por número de inscrição ou CPF"
                    class="w-full sm:w-64 rounded-lg border border-slate-300 px-3.5 py-2 text-xs font-mono-code focus:border-navy-700 focus:outline-none"
                >
                <button type="submit" class="px-4 py-2 rounded-lg bg-navy-900 hover:bg-navy-800 text-white text-xs font-bold transition cursor-pointer shrink-0">
                    Consultar
                </button>
            </form>
        </div>

        <!-- Atalhos rápidos dos 5 candidatos para demonstração ao vivo -->
        <div class="flex flex-wrap items-center gap-1.5 pt-2 border-t border-slate-100 text-xs">
            <span class="text-slate-500 font-semibold mr-1">Seleção rápida p/ demo:</span>
            <?php foreach ($candidatos as $candBtn): ?>
                <?php $selecionado = $candidatoPortal && (int) $candidatoPortal['id'] === (int) $candBtn['id']; ?>
                <a
                    href="?tab=portal&amp;busca=<?= urlencode($candBtn['numero_inscricao']) ?>&amp;doc=<?= urlencode($docSelecionado) ?>"
                    class="px-2.5 py-1 rounded-md font-mono-code text-[11px] font-semibold transition <?= $selecionado
                        ? 'bg-navy-900 text-white'
                        : 'bg-slate-100 hover:bg-slate-200 text-slate-700' ?>"
                >
                    <?= Format::e($candBtn['numero_inscricao']) ?> (<?= Format::e(explode(' ', $candBtn['nome'])[0]) ?>)
                </a>
            <?php endforeach; ?>
        </div>

        <?php if ($buscaTermo !== '' && !$candidatoPortal): ?>
            <div class="rounded-lg bg-rose-50 border border-rose-200 p-3.5 text-xs text-rose-900 font-medium">
                Nenhum candidato localizado para o termo informado (<strong><?= Format::e($buscaTermo) ?></strong>). Verifique o número de inscrição (ex.: <code>AAG-2026-0001</code>) ou CPF.
            </div>
        <?php endif; ?>

        <!-- Seletor dos 5 Documentos Oficiais -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-2.5 pt-2">
            <?php foreach ($documentos as $dKey => $dInfo): ?>
                <?php
                $ativo = ($dKey === $docSelecionado);
                $lib = $dInfo['liberado'];
                $buscaParam = $candidatoPortal ? $candidatoPortal['numero_inscricao'] : $buscaTermo;
                ?>
                <a
                    href="?tab=portal&amp;busca=<?= urlencode((string) $buscaParam) ?>&amp;doc=<?= urlencode($dKey) ?>"
                    class="rounded-lg border p-3 transition flex flex-col justify-between gap-1.5 <?= $ativo
                        ? 'border-navy-900 bg-navy-900 text-white shadow-sm'
                        : 'border-slate-200 bg-slate-50 hover:bg-white text-slate-800' ?>"
                >
                    <div class="flex items-center justify-between gap-1">
                        <span class="font-mono-code text-[10px] font-bold px-1.5 py-0.5 rounded <?= $ativo ? 'bg-white/15 text-amber-300' : 'bg-slate-200 text-slate-700' ?>">
                            <?= Format::e($dInfo['regra']) ?>
                        </span>
                        <span class="text-[10px] font-bold <?= $lib ? ($ativo ? 'text-emerald-300' : 'text-emerald-700') : ($ativo ? 'text-amber-300' : 'text-rose-700') ?>">
                            <?= $lib ? '● Liberado' : '🔒 Bloqueado' ?>
                        </span>
                    </div>
                    <strong class="text-xs font-bold leading-snug"><?= Format::e($dInfo['titulo']) ?></strong>
                </a>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- ÁREA DE EXIBIÇÃO / VALIDAÇÃO DE PRAZO (RN07 / RN08) / DOCUMENTO IMPRIMÍVEL (RNF05) -->
    <?php if (!$docMeta['liberado']): ?>
        <?php
        $faseNecessaria = $docMeta['regra'] === 'RN07' ? Auth::FASE_POS_INSCRICAO_7D : Auth::FASE_POS_PROVA_1D;
        $descPrazo = $docMeta['regra'] === 'RN07'
            ? 'apenas após 7 dias do encerramento das inscrições (Fase 3 — Pós-Inscrição +7 dias)'
            : 'apenas a partir de 1 dia após a realização das provas (Fase 4 — Pós-Prova +1 dia)';
        ?>
        <section class="bg-white border border-amber-300 rounded-xl shadow-sm p-6 space-y-4 no-print">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="flex items-center gap-2.5">
                    <span class="font-mono-code text-xs font-bold px-2.5 py-1 rounded bg-rose-700 text-white">
                        Bloqueado conforme <?= Format::e($docMeta['regra']) ?>
                    </span>
                    <h2 class="text-base font-extrabold text-navy-900">
                        Emissão Indisponível no Prazo Atual: <?= Format::e($docMeta['titulo']) ?>
                    </h2>
                </div>
                <span class="text-xs font-mono-code text-slate-500">
                    Fase atual: <?= Format::e($fases[$faseAtual]['label']) ?>
                </span>
            </div>

            <p class="text-sm text-slate-700 leading-relaxed">
                Conforme a regra de negócio <strong><?= Format::e($docMeta['regra']) ?></strong>, o documento <strong>«<?= Format::e($docMeta['titulo']) ?>»</strong> só pode ser emitido e consultado pelo candidato <strong><?= $descPrazo ?></strong>.
            </p>

            <form method="POST" action="?tab=portal&amp;busca=<?= urlencode((string) ($candidatoPortal['numero_inscricao'] ?? '')) ?>&amp;doc=<?= urlencode($docSelecionado) ?>">
                <input type="hidden" name="action" value="set_fase">
                <input type="hidden" name="redirect_tab" value="portal">
                <input type="hidden" name="fase" value="<?= $faseNecessaria ?>">
                <button
                    type="submit"
                    class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-navy-900 hover:bg-navy-800 text-white text-xs font-bold transition cursor-pointer"
                >
                    <span>Avançar Simulador de Data para Liberar <?= Format::e($docMeta['regra']) ?></span>
                    <span>→</span>
                </button>
            </form>
        </section>
    <?php else: ?>
        <!-- Barra de Ação de Impressão (RNF05) -->
        <div class="flex items-center justify-between bg-navy-900 text-white px-5 py-3 rounded-xl shadow-sm no-print">
            <div class="text-xs">
                <span class="font-mono-code font-bold text-amber-300"><?= Format::e($docMeta['regra']) ?> LIBERADO</span>
                <span class="mx-2 text-slate-400">|</span>
                <span>Layout oficial padronizado pronto para impressão A4 (<strong>RNF05</strong>)</span>
            </div>
            <button
                type="button"
                data-print-doc
                id="btn-imprimir-documento"
                class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-amber-400 hover:bg-amber-300 text-slate-950 text-xs font-extrabold shadow-sm transition cursor-pointer"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6.72 13.829c-.24.03-.48.062-.72.096m.72-.096a42.415 42.415 0 0110.56 0m-10.56 0L6.34 18m10.94-4.171c.24.03.48.062.72.096m-.72-.096L17.66 18m0 0l.229 2.523a1.125 1.125 0 01-1.12 1.227H7.231c-.662 0-1.18-.568-1.12-1.227L6.34 18m11.318 0h1.091A2.25 2.25 0 0021 15.75V9.456c0-1.081-.768-2.015-1.837-2.175a48.055 48.055 0 00-1.913-.247M6.34 18H5.25A2.25 2.25 0 013 15.75V9.456c0-1.081.768-2.015 1.837-2.175a48.041 48.041 0 011.913-.247m10.5 0a48.536 48.536 0 00-10.5 0m10.5 0V3.375c0-.621-.504-1.125-1.125-1.125h-8.25c-.621 0-1.125.504-1.125 1.125v3.659M18 10.5h.008v.008H18V10.5zm-3 0h.008v.008H15V10.5z"/></svg>
                <span>Imprimir Documento (RNF05)</span>
            </button>
        </div>

        <!-- DOCUMENTO OFICIAL PADRONIZADO (RNF05) -->
        <article class="print-document bg-white border border-slate-300 rounded-xl shadow-sm p-6 sm:p-8 space-y-6">
            <!-- Cabeçalho Institucional Padronizado de Documento -->
            <div class="border-b-2 border-navy-900 pb-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div class="flex items-center gap-3.5">
                    <div class="w-12 h-12 rounded-lg bg-navy-900 text-amber-400 font-extrabold text-lg flex items-center justify-center shrink-0">
                        AAG
                    </div>
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-widest text-slate-500">Banca Examinadora Oficial — AAG Seleções</p>
                        <h2 class="text-base sm:text-lg font-extrabold text-navy-900">
                            <?= Format::e($editalAtivo['titulo'] ?? '') ?>
                        </h2>
                        <p class="text-xs text-slate-600"><?= Format::e($editalAtivo['orgao'] ?? '') ?></p>
                    </div>
                </div>
                <div class="text-left sm:text-right font-mono-code text-[11px] text-slate-600">
                    <strong class="block text-navy-900 uppercase"><?= Format::e($docMeta['titulo']) ?></strong>
                    <span>Emissão: <?= date('d/m/Y H:i') ?></span>
                    <span class="block">Autenticação: AAG-<?= strtoupper(substr(md5($docSelecionado . ($candidatoPortal['numero_inscricao'] ?? 'GERAL')), 0, 8)) ?></span>
                </div>
            </div>

            <?php if ($docSelecionado === 'cartao'): ?>
                <!-- 1. CARTÃO DE CONFIRMAÇÃO DE INSCRIÇÃO (RN07) -->
                <?php if (!$candidatoPortal): ?>
                    <p class="text-sm text-slate-600">Selecione ou busque um candidato acima para emitir o Cartão de Confirmação individual.</p>
                <?php else: ?>
                    <div class="space-y-5">
                        <div class="bg-slate-50 border border-slate-200 rounded-lg p-4 grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                            <div>
                                <span class="text-slate-500 block">Número de Inscrição (RN02)</span>
                                <strong class="text-base font-mono-code font-extrabold text-navy-900"><?= Format::e($candidatoPortal['numero_inscricao']) ?></strong>
                            </div>
                            <div>
                                <span class="text-slate-500 block">Situação da Taxa de Inscrição</span>
                                <strong class="uppercase <?= $candidatoPortal['status_pagamento'] === 'pago' ? 'text-emerald-700' : 'text-amber-700' ?>">
                                    <?= Format::e($candidatoPortal['status_pagamento']) ?> (<?= Format::brl((float) ($editalAtivo['taxa_inscricao'] ?? 95)) ?>)
                                </strong>
                            </div>
                            <div>
                                <span class="text-slate-500 block">Nome do Candidato</span>
                                <strong class="text-sm text-slate-900"><?= Format::e($candidatoPortal['nome']) ?></strong>
                            </div>
                            <div>
                                <span class="text-slate-500 block">CPF / Data de Nascimento</span>
                                <strong class="font-mono-code text-slate-900">
                                    <?= Format::maskCpf($candidatoPortal['cpf']) ?> • <?= Format::dateBr($candidatoPortal['data_nascimento']) ?>
                                </strong>
                            </div>
                            <div>
                                <span class="text-slate-500 block">Cargo / Localidade de Lotação (RN09)</span>
                                <strong class="text-slate-900"><?= Format::e($candidatoPortal['cargo_nome'] . ' — ' . $candidatoPortal['cargo_localidade']) ?></strong>
                            </div>
                            <div>
                                <span class="text-slate-500 block">Modalidade de Concorrência</span>
                                <strong class="text-slate-900">
                                    <?= (int) $candidatoPortal['pcd'] === 1 ? 'Pessoa com Deficiência (PcD) — ' . Format::e($candidatoPortal['tipo_deficiencia']) : 'Ampla Concorrência' ?>
                                </strong>
                            </div>
                        </div>

                        <div class="border-2 border-navy-900 rounded-lg p-5 space-y-2">
                            <h3 class="text-xs font-extrabold uppercase tracking-wider text-navy-900">Local Designado de Realização de Prova (RF05 / RN07)</h3>
                            <?php if (!empty($candidatoPortal['nome_local'])): ?>
                                <p class="text-sm font-bold text-slate-900"><?= Format::e($candidatoPortal['nome_local']) ?></p>
                                <p class="text-xs text-slate-700">
                                    Prédio/Bloco: <strong><?= Format::e($candidatoPortal['local_bloco']) ?></strong> •
                                    Sala: <strong><?= Format::e($candidatoPortal['local_sala']) ?></strong> •
                                    Data: <strong class="font-mono-code"><?= Format::dateBr($editalAtivo['data_prova'] ?? '') ?></strong> •
                                    Abertura/Início: <strong class="font-mono-code"><?= Format::e($candidatoPortal['local_horario']) ?></strong>
                                </p>
                                <p class="text-xs text-slate-500">Endereço: <?= Format::e($candidatoPortal['local_endereco']) ?></p>
                            <?php else: ?>
                                <p class="text-xs text-amber-800 font-semibold">Candidato aguardando alocação de sala pelo Departamento de Seleção.</p>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>

            <?php elseif ($docSelecionado === 'concorrencia'): ?>
                <!-- 2. RELAÇÃO CANDIDATO/VAGA E LOCAIS DE PROVA (RN07) -->
                <div class="space-y-5">
                    <div>
                        <h3 class="text-sm font-bold text-navy-900 mb-2">Quadro Oficial de Concorrência — Relação Candidato/Vaga (RN07 / RN09)</h3>
                        <table class="w-full text-left text-xs border border-slate-200">
                            <thead class="bg-slate-100 text-slate-700 uppercase">
                                <tr>
                                    <th class="px-3.5 py-2.5">Cargo / Localidade</th>
                                    <th class="px-3.5 py-2.5 text-center">Vagas Totais</th>
                                    <th class="px-3.5 py-2.5 text-center">Vagas PcD</th>
                                    <th class="px-3.5 py-2.5 text-center">Total Inscritos</th>
                                    <th class="px-3.5 py-2.5 text-center">Inscritos PcD</th>
                                    <th class="px-3.5 py-2.5 text-right">Relação Cand./Vaga</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-200">
                                <?php foreach ($cargos as $cg): ?>
                                    <?php $rel = ((int) $cg['total_inscritos']) / max(1, (int) $cg['vagas_totais']); ?>
                                    <tr>
                                        <td class="px-3.5 py-2.5 font-semibold"><?= Format::e($cg['nome'] . ' — ' . $cg['localidade']) ?></td>
                                        <td class="px-3.5 py-2.5 text-center font-mono-code"><?= (int) $cg['vagas_totais'] ?></td>
                                        <td class="px-3.5 py-2.5 text-center font-mono-code"><?= (int) $cg['vagas_pcd'] ?></td>
                                        <td class="px-3.5 py-2.5 text-center font-mono-code"><?= (int) $cg['total_inscritos'] ?></td>
                                        <td class="px-3.5 py-2.5 text-center font-mono-code"><?= (int) $cg['inscritos_pcd'] ?></td>
                                        <td class="px-3.5 py-2.5 text-right font-mono-code font-bold"><?= number_format($rel, 2, ',', '.') ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <div>
                        <h3 class="text-sm font-bold text-navy-900 mb-2">Lista Oficial de Locais de Aplicação de Prova (RN07)</h3>
                        <table class="w-full text-left text-xs border border-slate-200">
                            <thead class="bg-slate-100 text-slate-700 uppercase">
                                <tr>
                                    <th class="px-3.5 py-2.5">Instituição / Polo</th>
                                    <th class="px-3.5 py-2.5">Bloco / Sala</th>
                                    <th class="px-3.5 py-2.5">Endereço</th>
                                    <th class="px-3.5 py-2.5 text-center">Horário</th>
                                    <th class="px-3.5 py-2.5 text-right">Alocados / Capacidade</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-200">
                                <?php foreach ($locaisProva as $lp): ?>
                                    <tr>
                                        <td class="px-3.5 py-2.5 font-semibold"><?= Format::e($lp['nome_local']) ?></td>
                                        <td class="px-3.5 py-2.5"><?= Format::e($lp['bloco'] . ' — ' . $lp['sala']) ?></td>
                                        <td class="px-3.5 py-2.5"><?= Format::e($lp['endereco']) ?></td>
                                        <td class="px-3.5 py-2.5 text-center font-mono-code"><?= Format::e($lp['horario']) ?></td>
                                        <td class="px-3.5 py-2.5 text-right font-mono-code"><?= (int) $lp['ocupados'] ?> / <?= (int) $lp['capacidade'] ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

            <?php elseif ($docSelecionado === 'gabarito'): ?>
                <!-- 3. GABARITO OFICIAL (RN08 / RN10 / RN11) -->
                <div class="space-y-4">
                    <h3 class="text-sm font-bold text-navy-900">
                        Gabarito Oficial — <?= Format::e($provaObjetiva['titulo'] ?? 'Prova Objetiva') ?>
                    </h3>

                    <table class="w-full text-center text-xs border border-slate-200">
                        <thead class="bg-slate-100 text-slate-700 uppercase">
                            <tr>
                                <th class="px-3 py-2.5 text-left">Referência</th>
                                <?php for ($q = 1; $q <= $qtdQuestoes; $q++): ?>
                                    <th class="px-3 py-2.5 font-mono-code">Questão <?= $q ?></th>
                                <?php endfor; ?>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200">
                            <tr>
                                <td class="px-3 py-3 text-left font-bold text-navy-900">Gabarito Oficial da Banca</td>
                                <?php for ($q = 1; $q <= $qtdQuestoes; $q++): ?>
                                    <?php $g = $gabaritoOficial[$q] ?? null; ?>
                                    <td class="px-3 py-3 font-mono-code font-extrabold text-sm <?= !empty($g['anulada']) ? 'text-amber-800 bg-amber-50' : 'text-navy-900' ?>">
                                        <?= !empty($g['anulada']) ? 'ANULADA*' : Format::e($g['alternativa_correta'] ?? '—') ?>
                                    </td>
                                <?php endfor; ?>
                            </tr>
                            <?php if ($candidatoPortal && $candidatoPortal['presenca'] !== 'ausente'): ?>
                                <?php $respCand = $respostasPorCandidato[(int) $candidatoPortal['id']] ?? []; ?>
                                <tr>
                                    <td class="px-3 py-2.5 text-left font-medium text-slate-700">
                                        Respostas de <?= Format::e($candidatoPortal['numero_inscricao']) ?>
                                    </td>
                                    <?php for ($q = 1; $q <= $qtdQuestoes; $q++): ?>
                                        <td class="px-3 py-2.5 font-mono-code font-semibold text-slate-800">
                                            <?= Format::e($respCand[$q] ?? '—') ?>
                                        </td>
                                    <?php endfor; ?>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                    <p class="text-[11px] text-slate-500">
                        * Questões anuladas após julgamento de recursos administrativos atribuem pontuação integral a todos os candidatos presentes (RN11).
                    </p>
                </div>

            <?php elseif ($docSelecionado === 'parcial'): ?>
                <!-- 4. RESULTADO PARCIAL — SEM CLASSIFICAÇÃO (RF07 / RN08 / RNF02) -->
                <div class="space-y-4">
                    <div>
                        <h3 class="text-sm font-bold text-navy-900">Resultado Parcial de Notas — Sem Classificação (RF07 / RN08)</h3>
                        <p class="text-xs text-slate-500">Divulgação preliminar de desempenho antes da fase recursal final. CPFs anonimizados conforme LGPD (RNF02).</p>
                    </div>

                    <table class="w-full text-left text-xs border border-slate-200">
                        <thead class="bg-slate-100 text-slate-700 uppercase">
                            <tr>
                                <th class="px-3 py-2.5">Inscrição</th>
                                <th class="px-3 py-2.5">Candidato</th>
                                <th class="px-3 py-2.5">CPF (LGPD)</th>
                                <th class="px-3 py-2.5">Cargo</th>
                                <th class="px-3 py-2.5 text-center">Objetiva</th>
                                <th class="px-3 py-2.5 text-center">Prática</th>
                                <th class="px-3 py-2.5 text-center">Nota Total</th>
                                <th class="px-3 py-2.5">Situação Preliminar</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200">
                            <?php foreach ($candidatos as $c): ?>
                                <?php
                                $destaque = $candidatoPortal && (int) $candidatoPortal['id'] === (int) $c['id'];
                                $elim = ($c['status_concurso'] === 'eliminado');
                                ?>
                                <tr class="<?= $destaque ? 'bg-amber-50/70' : '' ?>">
                                    <td class="px-3 py-2.5 font-mono-code font-bold"><?= Format::e($c['numero_inscricao']) ?></td>
                                    <td class="px-3 py-2.5 font-semibold"><?= Format::e($c['nome']) ?></td>
                                    <td class="px-3 py-2.5 font-mono-code"><?= Format::maskCpf($c['cpf']) ?></td>
                                    <td class="px-3 py-2.5"><?= Format::e($c['cargo_nome']) ?></td>
                                    <td class="px-3 py-2.5 text-center font-mono-code"><?= $c['presenca'] === 'ausente' ? '—' : Format::score((float) $c['nota_objetiva']) ?></td>
                                    <td class="px-3 py-2.5 text-center font-mono-code"><?= $c['presenca'] === 'ausente' ? '—' : Format::score((float) $c['nota_pratica']) ?></td>
                                    <td class="px-3 py-2.5 text-center font-mono-code font-bold"><?= $c['presenca'] === 'ausente' ? '—' : Format::score((float) $c['nota_final']) ?></td>
                                    <td class="px-3 py-2.5">
                                        <strong><?= $elim ? 'ELIMINADO' : 'HABILITADO' ?></strong>
                                        <?php if ($c['motivo_eliminacao']): ?>
                                            <span class="block text-[11px] text-rose-700"><?= Format::e($c['motivo_eliminacao']) ?></span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

            <?php elseif ($docSelecionado === 'final'): ?>
                <!-- 5. RESULTADO FINAL COM CLASSIFICAÇÃO E DESEMPATE POR IDADE (RF08 / RN06 / RN08) -->
                <?php if ((int) ($editalAtivo['resultado_final_consolidado'] ?? 0) !== 1): ?>
                    <div class="rounded-lg bg-amber-50 border border-amber-300 p-4 text-xs text-amber-950">
                        O Resultado Parcial foi emitido, porém o <strong>Resultado Final Consolidado</strong> aguarda homologação pelo Supervisor de Seleção na aba «Gabarito, Correção e Recursos».
                    </div>
                <?php else: ?>
                    <div class="space-y-5">
                        <div>
                            <h3 class="text-sm font-bold text-navy-900">Resultado Final Homologado — Ordem de Classificação e Desempate (RN06)</h3>
                            <p class="text-xs text-slate-500">Critério legal de desempate aplicado automaticamente: maior idade na data de referência (RN06).</p>
                        </div>

                        <?php foreach ($resultadoPorCargo as $bloco): ?>
                            <?php $cg = $bloco['cargo']; ?>
                            <div class="space-y-2">
                                <h4 class="text-xs font-extrabold uppercase tracking-wider text-navy-900 bg-slate-100 px-3 py-2 rounded">
                                    Cargo: <?= Format::e($cg['nome'] . ' — ' . $cg['localidade']) ?> (<?= (int) $cg['vagas_totais'] ?> Vagas Totais | <?= (int) $cg['vagas_pcd'] ?> PcD)
                                </h4>
                                <table class="w-full text-left text-xs border border-slate-200">
                                    <thead class="bg-slate-50 text-slate-700 uppercase">
                                        <tr>
                                            <th class="px-3 py-2">Posição</th>
                                            <th class="px-3 py-2">Inscrição</th>
                                            <th class="px-3 py-2">Candidato / CPF (RNF02)</th>
                                            <th class="px-3 py-2 text-center">Nascimento</th>
                                            <th class="px-3 py-2 text-center">Nota Final</th>
                                            <th class="px-3 py-2">Situação / Indicação de Desempate</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-200">
                                        <?php if (empty($bloco['classificados'])): ?>
                                            <tr>
                                                <td colspan="6" class="px-3 py-3 text-center text-slate-500">Nenhum candidato aprovado neste cargo.</td>
                                            </tr>
                                        <?php endif; ?>
                                        <?php foreach ($bloco['classificados'] as $c): ?>
                                            <?php $destaque = $candidatoPortal && (int) $candidatoPortal['id'] === (int) $c['id']; ?>
                                            <tr class="<?= $destaque ? 'bg-amber-50/70' : '' ?>">
                                                <td class="px-3 py-2.5 font-mono-code font-extrabold text-navy-900">
                                                    <?= (int) $c['classificacao_geral'] ?>º Geral<?= $c['classificacao_pcd'] ? ' (' . (int) $c['classificacao_pcd'] . 'º PcD)' : '' ?>
                                                </td>
                                                <td class="px-3 py-2.5 font-mono-code"><?= Format::e($c['numero_inscricao']) ?></td>
                                                <td class="px-3 py-2.5">
                                                    <strong class="block"><?= Format::e($c['nome']) ?></strong>
                                                    <span class="font-mono-code text-[11px] text-slate-500"><?= Format::maskCpf($c['cpf']) ?></span>
                                                </td>
                                                <td class="px-3 py-2.5 text-center font-mono-code"><?= Format::dateBr($c['data_nascimento']) ?></td>
                                                <td class="px-3 py-2.5 text-center font-mono-code font-extrabold text-emerald-800"><?= Format::score((float) $c['nota_final']) ?></td>
                                                <td class="px-3 py-2.5">
                                                    <strong class="text-emerald-800">APROVADO<?= (int) $c['pcd'] === 1 ? ' (PcD)' : '' ?></strong>
                                                    <?php if (!empty($c['criterio_desempate'])): ?>
                                                        <span class="block text-[11px] font-semibold text-amber-900"><?= Format::e($c['criterio_desempate']) ?></span>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            <?php endif; ?>

            <div class="pt-4 border-t border-slate-200 flex items-center justify-between text-[10px] text-slate-500">
                <span>Documento emitido eletronicamente pelo Portal Oficial AAG Seleções (RNF05).</span>
                <span class="font-mono-code">Conformidade LGPD — RNF02</span>
            </div>
        </article>
    <?php endif; ?>
</div>
