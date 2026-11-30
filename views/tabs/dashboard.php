<?php

declare(strict_types=1);

use App\Support\Auth;
use App\Support\Format;

$cadAberto = Auth::isRegistrationOpen();
$posInscLiberado = Auth::isPostRegistrationReleased();
$posProvaLiberado = Auth::isPostExamReleased();
?>
<div class="space-y-6">
    <!-- Cabeçalho do Concurso Ativo -->
    <section class="bg-white border border-slate-200 rounded-xl shadow-sm p-6">
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div class="space-y-1">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="px-2.5 py-0.5 rounded-full text-xs font-bold uppercase tracking-wider bg-emerald-100 text-emerald-800 border border-emerald-200">
                        Concurso Ativo
                    </span>
                    <span class="font-mono-code text-xs font-semibold text-slate-500">
                        Código <?= Format::e($editalAtivo['codigo'] ?? '01/2026') ?>
                    </span>
                </div>
                <h1 class="text-xl sm:text-2xl font-extrabold text-navy-900 tracking-tight">
                    <?= Format::e($editalAtivo['titulo'] ?? '') ?>
                </h1>
                <p class="text-sm text-slate-600">
                    <?= Format::e($editalAtivo['orgao'] ?? '') ?>
                </p>
            </div>

            <div class="flex flex-wrap gap-3 text-xs">
                <div class="bg-slate-50 border border-slate-200 rounded-lg px-3.5 py-2">
                    <span class="block text-slate-500">Taxa de Inscrição</span>
                    <strong class="text-sm font-bold text-navy-900"><?= Format::brl((float) ($editalAtivo['taxa_inscricao'] ?? 95)) ?></strong>
                </div>
                <div class="bg-slate-50 border border-slate-200 rounded-lg px-3.5 py-2">
                    <span class="block text-slate-500">Corte Geral (RN05)</span>
                    <strong class="text-sm font-bold text-navy-900"><?= Format::score((float) ($editalAtivo['minimo_geral_percentual'] ?? 50), 0) ?>% mín.</strong>
                </div>
                <div class="bg-slate-50 border border-slate-200 rounded-lg px-3.5 py-2">
                    <span class="block text-slate-500">Data da Prova</span>
                    <strong class="text-sm font-bold text-navy-900 font-mono-code"><?= Format::dateBr($editalAtivo['data_prova'] ?? '') ?></strong>
                </div>
            </div>
        </div>
    </section>

    <!-- Cards de Indicadores Principais -->
    <section class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4" aria-label="Indicadores do Concurso">
        <div class="bg-white border border-slate-200 rounded-xl p-5 shadow-sm">
            <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">Total de Inscritos</span>
            <div class="mt-2 flex items-baseline justify-between">
                <strong class="text-3xl font-extrabold text-navy-900 font-mono-code"><?= (int) $metricas['totalInscritos'] ?></strong>
                <span class="text-xs font-semibold px-2 py-0.5 rounded bg-indigo-50 text-indigo-700 border border-indigo-200">
                    <?= (int) $metricas['totalPcdInscritos'] ?> PcD
                </span>
            </div>
            <p class="mt-1.5 text-xs text-slate-500">
                <?= (int) $metricas['totalPresentes'] ?> presentes • <?= (int) $metricas['totalAusentes'] ?> ausentes
            </p>
        </div>

        <div class="bg-white border border-slate-200 rounded-xl p-5 shadow-sm">
            <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">Vagas Ofertadas (RN09)</span>
            <div class="mt-2 flex items-baseline justify-between">
                <strong class="text-3xl font-extrabold text-navy-900 font-mono-code"><?= (int) $metricas['totalVagasGerais'] ?></strong>
                <span class="text-xs font-semibold px-2 py-0.5 rounded bg-sky-50 text-sky-700 border border-sky-200">
                    + <?= (int) $metricas['totalVagasPcd'] ?> reservadas PcD
                </span>
            </div>
            <p class="mt-1.5 text-xs text-slate-500">Distribuídas em <?= count($cargos) ?> cargos/localidades</p>
        </div>

        <div class="bg-white border border-slate-200 rounded-xl p-5 shadow-sm">
            <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">Relação Candidato / Vaga</span>
            <div class="mt-2 flex items-baseline justify-between">
                <strong class="text-3xl font-extrabold text-navy-900 font-mono-code"><?= number_format((float) $metricas['relacaoGeral'], 2, ',', '.') ?></strong>
                <span class="text-xs font-medium text-slate-500">cand./vaga geral</span>
            </div>
            <p class="mt-1.5 text-xs text-slate-500">
                <?= $posInscLiberado ? 'Divulgação pública liberada (RN07)' : 'Aguardando prazo +7d pós-inscrição (RN07)' ?>
            </p>
        </div>

        <div class="bg-white border border-slate-200 rounded-xl p-5 shadow-sm">
            <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">Desempenho Consolidado</span>
            <div class="mt-2 flex items-baseline gap-3">
                <strong class="text-3xl font-extrabold text-emerald-700 font-mono-code"><?= (int) $metricas['totalAprovados'] ?></strong>
                <span class="text-xs font-semibold text-emerald-700">Habilitados/Aprovados</span>
            </div>
            <p class="mt-1.5 text-xs text-rose-700 font-medium">
                <?= (int) $metricas['totalEliminados'] ?> eliminados (RN04 / RN05 / Ausência)
            </p>
        </div>
    </section>

    <!-- Linha do Tempo das Regras de Prazo (RN01, RN07, RN08) -->
    <section class="bg-white border border-slate-200 rounded-xl shadow-sm p-6 space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
            <div>
                <h2 class="text-base font-bold text-navy-900">Status das Fases e Prazos Legais do Concurso</h2>
                <p class="text-xs text-slate-500">Altere o simulador de fase na barra superior para validar os bloqueios automáticos em tempo real.</p>
            </div>
            <span class="text-xs font-mono-code px-2.5 py-1 rounded bg-slate-100 text-slate-700 font-semibold">
                Fase Atual: <?= Format::e($fases[$faseAtual]['label']) ?>
            </span>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div class="border rounded-lg p-4 <?= $cadAberto ? 'bg-emerald-50/60 border-emerald-300' : 'bg-rose-50/50 border-rose-200' ?>">
                <div class="flex items-center justify-between mb-1.5">
                    <span class="font-mono-code text-xs font-bold px-2 py-0.5 rounded <?= $cadAberto ? 'bg-emerald-700 text-white' : 'bg-rose-700 text-white' ?>">RN01</span>
                    <span class="text-xs font-bold <?= $cadAberto ? 'text-emerald-800' : 'text-rose-800' ?>">
                        <?= $cadAberto ? 'CADASTROS ABERTOS' : 'BLOQUEADO (> 5 DIAS)' ?>
                    </span>
                </div>
                <p class="text-xs text-slate-700">
                    Cadastro administrativo de candidatos permitido até 5 dias após o encerramento das inscrições.
                </p>
            </div>

            <div class="border rounded-lg p-4 <?= $posInscLiberado ? 'bg-emerald-50/60 border-emerald-300' : 'bg-amber-50/60 border-amber-200' ?>">
                <div class="flex items-center justify-between mb-1.5">
                    <span class="font-mono-code text-xs font-bold px-2 py-0.5 rounded <?= $posInscLiberado ? 'bg-emerald-700 text-white' : 'bg-amber-600 text-white' ?>">RN07</span>
                    <span class="text-xs font-bold <?= $posInscLiberado ? 'text-emerald-800' : 'text-amber-800' ?>">
                        <?= $posInscLiberado ? 'LIBERADO (+7 DIAS)' : 'AGUARDANDO +7 DIAS' ?>
                    </span>
                </div>
                <p class="text-xs text-slate-700">
                    Cartão de Confirmação, Lista de Locais de Prova e Relação Candidato/Vaga liberados após 7 dias das inscrições.
                </p>
            </div>

            <div class="border rounded-lg p-4 <?= $posProvaLiberado ? 'bg-emerald-50/60 border-emerald-300' : 'bg-amber-50/60 border-amber-200' ?>">
                <div class="flex items-center justify-between mb-1.5">
                    <span class="font-mono-code text-xs font-bold px-2 py-0.5 rounded <?= $posProvaLiberado ? 'bg-emerald-700 text-white' : 'bg-amber-600 text-white' ?>">RN08</span>
                    <span class="text-xs font-bold <?= $posProvaLiberado ? 'text-emerald-800' : 'text-amber-800' ?>">
                        <?= $posProvaLiberado ? 'LIBERADO (+1 DIA PROVA)' : 'AGUARDANDO PÓS-PROVA' ?>
                    </span>
                </div>
                <p class="text-xs text-slate-700">
                    Gabarito Oficial, Resultado Parcial e Resultado Final liberados a partir de 1 dia após a aplicação da prova.
                </p>
            </div>
        </div>
    </section>

    <!-- Quadro de Vagas e Relação Candidato/Vaga por Cargo/Localidade (RN09) -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <section class="bg-white border border-slate-200 rounded-xl shadow-sm overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between">
                <h2 class="text-sm font-bold text-navy-900">Quadro de Cargos, Localidades e Concorrência (RN09)</h2>
                <a href="?tab=editais" class="text-xs font-semibold text-navy-700 hover:underline">Gerenciar →</a>
            </div>
            <div class="overflow-x-auto table-scroll">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 text-slate-600 uppercase tracking-wider border-b border-slate-200">
                        <tr>
                            <th class="px-4 py-3">Cargo / Localidade</th>
                            <th class="px-4 py-3 text-center">Vagas Totais</th>
                            <th class="px-4 py-3 text-center">Reserva PcD</th>
                            <th class="px-4 py-3 text-center">Inscritos</th>
                            <th class="px-4 py-3 text-right">Cand./Vaga</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php foreach ($cargos as $cg): ?>
                            <?php
                            $insc = (int) $cg['total_inscritos'];
                            $vagas = max(1, (int) $cg['vagas_totais']);
                            $rel = $insc / $vagas;
                            ?>
                            <tr class="hover:bg-slate-50">
                                <td class="px-4 py-3">
                                    <strong class="block text-slate-900 font-semibold"><?= Format::e($cg['nome']) ?></strong>
                                    <span class="text-slate-500"><?= Format::e($cg['localidade']) ?></span>
                                </td>
                                <td class="px-4 py-3 text-center font-mono-code font-semibold"><?= (int) $cg['vagas_totais'] ?></td>
                                <td class="px-4 py-3 text-center">
                                    <span class="px-2 py-0.5 rounded bg-indigo-50 text-indigo-700 font-mono-code font-semibold">
                                        <?= (int) $cg['vagas_pcd'] ?> PcD
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-center font-mono-code">
                                    <?= $insc ?> <span class="text-slate-400">(<?= (int) $cg['inscritos_pcd'] ?> PcD)</span>
                                </td>
                                <td class="px-4 py-3 text-right font-mono-code font-bold text-navy-800">
                                    <?= number_format($rel, 2, ',', '.') ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <!-- Resumo de Provas Configuradas (RN03, RN10) -->
        <section class="bg-white border border-slate-200 rounded-xl shadow-sm overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between">
                <h2 class="text-sm font-bold text-navy-900">Etapas Avaliativas Configuradas (RN03 / RN10)</h2>
                <a href="?tab=gabarito" class="text-xs font-semibold text-navy-700 hover:underline">Gabarito &amp; Correção →</a>
            </div>
            <div class="p-5 space-y-3">
                <?php foreach ($provas as $prv): ?>
                    <div class="border border-slate-200 rounded-lg p-3.5 bg-slate-50/60 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                        <div>
                            <div class="flex items-center gap-2">
                                <strong class="text-xs sm:text-sm font-bold text-navy-900"><?= Format::e($prv['titulo']) ?></strong>
                                <span class="text-[10px] font-bold uppercase px-2 py-0.5 rounded <?= $prv['tipo'] === 'objetiva' ? 'bg-sky-100 text-sky-800' : 'bg-amber-100 text-amber-800' ?>">
                                    <?= $prv['tipo'] === 'objetiva' ? 'Objetiva' : 'Prática (RN03)' ?>
                                </span>
                            </div>
                            <p class="text-xs text-slate-600 mt-1">
                                <?php if ($prv['tipo'] === 'objetiva'): ?>
                                    Caráter <strong>Eliminatório</strong> • <?= (int) $prv['qtd_questoes'] ?> questões (A–E) • Peso <?= Format::score((float) $prv['peso'], 0) ?> • Mínimo <?= Format::score((float) $prv['minimo_aprovacao_percentual'], 0) ?>% (RN04)
                                <?php else: ?>
                                    Caráter <strong>Classificatório</strong> • Registro exclusivo de <strong>Nota Final (0 a 10)</strong>, sem questões nem gabarito (RN03)
                                <?php endif; ?>
                            </p>
                        </div>
                    </div>
                <?php endforeach; ?>

                <?php if (!empty($locaisProva)): ?>
                    <?php $loc = $locaisProva[0]; ?>
                    <div class="border border-slate-200 rounded-lg p-3.5 bg-white flex items-center justify-between gap-2 text-xs">
                        <div>
                            <span class="text-slate-500 block">Local Principal Alocado (RF05):</span>
                            <strong class="text-slate-900"><?= Format::e($loc['nome_local']) ?> — <?= Format::e($loc['bloco']) ?>, <?= Format::e($loc['sala']) ?></strong>
                        </div>
                        <span class="font-mono-code font-bold px-2.5 py-1 rounded bg-slate-100 text-navy-900">
                            <?= (int) $loc['ocupados'] ?>/<?= (int) $loc['capacidade'] ?> lugares • <?= Format::e($loc['horario']) ?>
                        </span>
                    </div>
                <?php endif; ?>
            </div>
        </section>
    </div>

    <!-- Cenários Demonstrativos Pré-Cadastrados (5 Candidatos Seed — LGPD RNF02) -->
    <section class="bg-white border border-slate-200 rounded-xl shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
            <div>
                <h2 class="text-sm font-bold text-navy-900">Candidatos Demonstrativos Pré-Cadastrados (Conformidade LGPD — RNF02)</h2>
                <p class="text-xs text-slate-500">CPFs mascarados automaticamente em listagens gerais. Clique em «Ver no Portal» para emitir comprovantes.</p>
            </div>
            <a href="?tab=portal" class="text-xs font-semibold text-navy-700 hover:underline">Abrir Portal do Candidato →</a>
        </div>
        <div class="overflow-x-auto table-scroll">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-slate-600 uppercase tracking-wider border-b border-slate-200">
                    <tr>
                        <th class="px-4 py-3">Inscrição (RN02)</th>
                        <th class="px-4 py-3">Candidato / Nascimento</th>
                        <th class="px-4 py-3">CPF (RNF02)</th>
                        <th class="px-4 py-3">Cargo / Modalidade</th>
                        <th class="px-4 py-3 text-center">Nota Final</th>
                        <th class="px-4 py-3">Situação / Regra Demonstrada</th>
                        <th class="px-4 py-3 text-right">Ação</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php foreach ($candidatos as $c): ?>
                        <?php
                        $isPcd = (int) $c['pcd'] === 1;
                        $status = (string) $c['status_concurso'];
                        $badgeStatus = match ($status) {
                            'aprovado' => 'bg-emerald-100 text-emerald-800 border-emerald-200',
                            'habilitado' => 'bg-sky-100 text-sky-800 border-sky-200',
                            'eliminado' => 'bg-rose-100 text-rose-800 border-rose-200',
                            default => 'bg-slate-100 text-slate-700 border-slate-200',
                        };
                        ?>
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3 font-mono-code font-bold text-navy-800"><?= Format::e($c['numero_inscricao']) ?></td>
                            <td class="px-4 py-3">
                                <strong class="block text-slate-900"><?= Format::e($c['nome']) ?></strong>
                                <span class="text-slate-500 font-mono-code text-[11px]">
                                    Nasc.: <?= Format::dateBr($c['data_nascimento']) ?> (<?= Format::ageInYears($c['data_nascimento']) ?> anos)
                                </span>
                            </td>
                            <td class="px-4 py-3 font-mono-code text-slate-600"><?= Format::maskCpf($c['cpf']) ?></td>
                            <td class="px-4 py-3">
                                <span class="block text-slate-800 font-medium"><?= Format::e($c['cargo_nome']) ?> — <?= Format::e($c['cargo_localidade']) ?></span>
                                <?php if ($isPcd): ?>
                                    <span class="inline-block mt-0.5 px-2 py-0.5 rounded text-[10px] font-bold bg-indigo-100 text-indigo-800 border border-indigo-200">
                                        PcD • <?= Format::e($c['tipo_deficiencia']) ?>
                                    </span>
                                <?php else: ?>
                                    <span class="text-slate-400 text-[11px]">Ampla Concorrência</span>
                                <?php endif; ?>
                            </td>
                            <td class="px-4 py-3 text-center font-mono-code font-bold text-sm text-navy-900">
                                <?= $c['presenca'] === 'ausente' ? '—' : Format::score($c['nota_final'] !== null ? (float) $c['nota_final'] : null) ?>
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <span class="px-2 py-0.5 rounded border text-[11px] font-bold uppercase <?= $badgeStatus ?>">
                                        <?= Format::e($status) ?>
                                    </span>
                                    <?php if ($c['classificacao_geral']): ?>
                                        <span class="font-mono-code text-[11px] font-bold text-emerald-800">
                                            <?= (int) $c['classificacao_geral'] ?>º Geral<?= $c['classificacao_pcd'] ? ' / ' . (int) $c['classificacao_pcd'] . 'º PcD' : '' ?>
                                        </span>
                                    <?php endif; ?>
                                </div>
                                <?php if (!empty($c['criterio_desempate'])): ?>
                                    <span class="block text-[11px] text-amber-800 font-medium mt-0.5"><?= Format::e($c['criterio_desempate']) ?></span>
                                <?php elseif (!empty($c['motivo_eliminacao'])): ?>
                                    <span class="block text-[11px] text-rose-700 mt-0.5"><?= Format::e($c['motivo_eliminacao']) ?></span>
                                <?php endif; ?>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <a
                                    href="?tab=portal&amp;busca=<?= urlencode($c['numero_inscricao']) ?>"
                                    class="inline-flex items-center px-2.5 py-1 rounded bg-slate-100 hover:bg-navy-900 hover:text-white text-slate-700 font-semibold transition"
                                >
                                    Portal →
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>
