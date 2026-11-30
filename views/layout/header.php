<?php

declare(strict_types=1);

use App\Support\Auth;
use App\Support\Format;

$navTabs = [
    'dashboard' => ['label' => '1. Visão Geral', 'short' => 'Visão Geral', 'req' => 'Painel'],
    'editais' => ['label' => '2. Editais, Cargos e Provas', 'short' => 'Editais & Provas', 'req' => 'RF01–RF03'],
    'inscricoes' => ['label' => '3. Inscrições e Alocação', 'short' => 'Inscrições', 'req' => 'RF04–RF05'],
    'frequencia' => ['label' => '4. Frequência e Respostas', 'short' => 'Frequência', 'req' => 'RF06'],
    'gabarito' => ['label' => '5. Gabarito, Correção e Recursos', 'short' => 'Gabarito & Recursos', 'req' => 'RF07–RF08'],
    'portal' => ['label' => '6. Portal do Candidato', 'short' => 'Portal Candidato', 'req' => 'RF09'],
    'financeiro' => ['label' => '7. Relatório Financeiro', 'short' => 'Financeiro', 'req' => 'RF10'],
];

$faseInfo = $fases[$faseAtual];
$perfilInfo = $perfis[$perfilAtual];
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="AAG Seleções — Sistema Institucional de Gestão de Concursos Públicos (Protótipo Funcional de Engenharia de Requisitos)">
    <title>AAG Seleções — Gestão de Concursos Públicos</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        navy: {
                            950: '#071529',
                            900: '#0b1f3a',
                            800: '#12325e',
                            700: '#1b457d',
                            600: '#24589e'
                        }
                    }
                }
            }
        };
    </script>
    <link rel="stylesheet" href="/assets/css/app.css">
</head>
<body class="min-h-screen flex flex-col antialiased text-slate-800">

    <!-- BARRA FIXA DE DEMONSTRAÇÃO ACADÊMICA (SIMULADOR DE PERFIL RNF01 + SIMULADOR DE DATA RN01/RN07/RN08) -->
    <header class="sticky top-0 z-50 shadow-md no-print">
        <div class="bg-navy-950 text-slate-100 border-b border-slate-800">
            <div class="max-w-7xl mx-auto px-4 py-2.5 flex flex-col xl:flex-row xl:items-center xl:justify-between gap-2.5">
                <!-- Seletor Rápido de Perfil via Sessão PHP (RNF01) -->
                <div class="flex flex-wrap items-center gap-1.5">
                    <span class="inline-flex items-center gap-1.5 text-[11px] font-bold uppercase tracking-wider text-amber-400 mr-1">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z"/></svg>
                        Perfil (RNF01):
                    </span>
                    <?php foreach ($perfis as $key => $p): ?>
                        <?php $isActive = ($key === $perfilAtual); ?>
                        <form method="POST" action="?tab=<?= Format::e($activeTab) ?>" class="inline">
                            <input type="hidden" name="action" value="set_perfil">
                            <input type="hidden" name="redirect_tab" value="<?= Format::e($activeTab) ?>">
                            <input type="hidden" name="perfil" value="<?= Format::e($key) ?>">
                            <button
                                type="submit"
                                id="btn-perfil-<?= Format::e($key) ?>"
                                class="px-2.5 py-1 rounded text-xs font-semibold transition cursor-pointer <?= $isActive
                                    ? 'bg-amber-400 text-slate-950 shadow-sm ring-1 ring-amber-300'
                                    : 'bg-slate-800/90 text-slate-300 hover:bg-slate-700 hover:text-white' ?>"
                                title="<?= Format::e($p['desc']) ?>"
                            >
                                <?= Format::e($p['label']) ?>
                            </button>
                        </form>
                    <?php endforeach; ?>
                </div>

                <!-- Simulador de Fase / Data do Concurso (RN01, RN07, RN08) -->
                <div class="flex flex-wrap items-center gap-1.5">
                    <span class="inline-flex items-center gap-1.5 text-[11px] font-bold uppercase tracking-wider text-sky-400 mr-1">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        Fase/Prazo:
                    </span>
                    <?php foreach ($fases as $fNum => $f): ?>
                        <?php $isFaseAtiva = ($fNum === $faseAtual); ?>
                        <form method="POST" action="?tab=<?= Format::e($activeTab) ?>" class="inline">
                            <input type="hidden" name="action" value="set_fase">
                            <input type="hidden" name="redirect_tab" value="<?= Format::e($activeTab) ?>">
                            <input type="hidden" name="fase" value="<?= (int) $fNum ?>">
                            <button
                                type="submit"
                                id="btn-fase-<?= (int) $fNum ?>"
                                class="px-2.5 py-1 rounded text-xs font-semibold transition cursor-pointer <?= $isFaseAtiva
                                    ? 'bg-sky-500 text-white shadow-sm ring-1 ring-sky-300'
                                    : 'bg-slate-800/90 text-slate-300 hover:bg-slate-700 hover:text-white' ?>"
                                title="<?= Format::e($f['simDate'] . ' — ' . $f['desc']) ?>"
                            >
                                <?= Format::e($f['label']) ?>
                            </button>
                        </form>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- CABEÇALHO INSTITUCIONAL DA BANCA EXAMINADORA -->
        <div class="bg-navy-900 text-white">
            <div class="max-w-7xl mx-auto px-4 py-3.5 flex flex-col md:flex-row md:items-center md:justify-between gap-3">
                <div class="flex items-center gap-3.5">
                    <div class="w-11 h-11 rounded-lg bg-white/10 border border-white/20 flex items-center justify-center font-extrabold text-lg tracking-tight text-amber-400 shrink-0">
                        AAG
                    </div>
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="text-lg font-extrabold tracking-tight">AAG Seleções</span>
                            <span class="text-[11px] font-semibold uppercase tracking-wider px-2 py-0.5 rounded bg-navy-800 text-sky-200 border border-sky-400/20">
                                Banca Examinadora Oficial
                            </span>
                        </div>
                        <p class="text-xs text-slate-300">
                            <?= Format::e($editalAtivo['titulo'] ?? 'Sistema de Gestão de Concursos Públicos') ?>
                        </p>
                    </div>
                </div>

                <!-- Indicadores de Estado de Sessão e Regras de Prazo -->
                <div class="flex flex-wrap items-center gap-2 text-xs">
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md bg-navy-800 border border-white/10 text-slate-200">
                        <span class="w-2 h-2 rounded-full bg-emerald-400"></span>
                        Sessão: <strong class="text-white"><?= Format::e($perfilInfo['label']) ?></strong>
                    </span>
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md bg-navy-800 border border-white/10 text-slate-200 font-mono-code text-[11px]">
                        Data Sim.: <strong class="text-sky-300"><?= Format::e($faseInfo['simDate']) ?></strong>
                    </span>
                </div>
            </div>

            <!-- BARRA DE NAVEGAÇÃO POR ABAS COM INDICADORES DE ACESSO (RNF01) -->
            <nav aria-label="Módulos do Sistema" class="bg-navy-800/90 border-t border-white/10">
                <div class="max-w-7xl mx-auto px-4 flex items-center gap-1 overflow-x-auto table-scroll">
                    <?php foreach ($navTabs as $tabKey => $tabMeta): ?>
                        <?php
                        $allowed = Auth::canAccessTab($tabKey, $perfilAtual);
                        $isCurrent = ($tabKey === $activeTab);
                        ?>
                        <a
                            href="?tab=<?= Format::e($tabKey) ?>"
                            id="nav-tab-<?= Format::e($tabKey) ?>"
                            class="group relative py-2.5 px-3.5 text-xs font-semibold whitespace-nowrap border-b-2 transition flex items-center gap-1.5 <?= $isCurrent
                                ? 'border-amber-400 text-white bg-navy-900/60'
                                : ($allowed
                                    ? 'border-transparent text-slate-200 hover:text-white hover:bg-navy-900/30'
                                    : 'border-transparent text-slate-400 hover:text-rose-200 hover:bg-rose-950/30') ?>"
                            title="<?= $allowed ? Format::e($tabMeta['label']) : 'Módulo bloqueado para ' . Format::e($perfilInfo['label']) . ' (RNF01 — clique para testar bloqueio)' ?>"
                        >
                            <?php if (!$allowed): ?>
                                <svg class="w-3.5 h-3.5 text-rose-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z"/></svg>
                            <?php endif; ?>
                            <span><?= Format::e($tabMeta['label']) ?></span>
                            <span class="text-[10px] px-1.5 py-0.5 rounded font-mono-code <?= $isCurrent ? 'bg-amber-400/20 text-amber-300' : 'bg-white/10 text-slate-300' ?>">
                                <?= Format::e($tabMeta['req']) ?>
                            </span>
                        </a>
                    <?php endforeach; ?>
                </div>
            </nav>
        </div>
    </header>

    <!-- CONTEÚDO PRINCIPAL -->
    <main class="flex-1 max-w-7xl w-full mx-auto px-4 py-6 space-y-6">

        <!-- MENSAGENS FLASH DE VALIDAÇÃO DE REGRAS DE NEGÓCIO -->
        <?php if (!empty($flashes)): ?>
            <div class="space-y-2.5 no-print" role="region" aria-label="Notificações do Sistema">
                <?php foreach ($flashes as $f): ?>
                    <?php
                    $styleMap = [
                        'success' => 'bg-emerald-50 border-emerald-300 text-emerald-950',
                        'error' => 'bg-rose-50 border-rose-300 text-rose-950',
                        'warning' => 'bg-amber-50 border-amber-300 text-amber-950',
                        'info' => 'bg-sky-50 border-sky-300 text-sky-950',
                    ];
                    $badgeMap = [
                        'success' => 'bg-emerald-700 text-white',
                        'error' => 'bg-rose-700 text-white',
                        'warning' => 'bg-amber-600 text-white',
                        'info' => 'bg-navy-800 text-white',
                    ];
                    $boxClass = $styleMap[$f['type']] ?? $styleMap['info'];
                    $badgeClass = $badgeMap[$f['type']] ?? $badgeMap['info'];
                    ?>
                    <div class="border rounded-lg px-4 py-3 shadow-sm flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 <?= $boxClass ?>">
                        <div class="space-y-0.5">
                            <div class="flex flex-wrap items-center gap-2">
                                <?php if (!empty($f['rule'])): ?>
                                    <span class="text-[11px] font-bold uppercase tracking-wider px-2 py-0.5 rounded font-mono-code <?= $badgeClass ?>">
                                        <?= Format::e($f['rule']) ?>
                                    </span>
                                <?php endif; ?>
                                <strong class="text-sm font-bold"><?= Format::e($f['title']) ?></strong>
                            </div>
                            <p class="text-xs sm:text-sm opacity-90"><?= Format::e($f['message']) ?></p>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
