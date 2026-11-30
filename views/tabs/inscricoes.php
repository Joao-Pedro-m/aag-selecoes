<?php

declare(strict_types=1);

use App\Support\Auth;
use App\Support\Format;

$podeInscrever = Auth::canPerform('manage_inscricoes');
$prazoAberto = Auth::isRegistrationOpen();
?>
<div class="space-y-6">
    <!-- Cabeçalho do Módulo -->
    <div class="bg-white border border-slate-200 rounded-xl p-5 shadow-sm flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <div class="flex items-center gap-2">
                <span class="font-mono-code text-xs font-bold px-2 py-0.5 rounded bg-navy-900 text-white">RF04 • RF05 • RN01 • RN02</span>
                <h1 class="text-lg font-extrabold text-navy-900">Inscrições Administrativas e Alocação de Salas</h1>
            </div>
            <p class="text-xs text-slate-600 mt-1">
                Geração automática de protocolo (<code class="font-mono-code font-semibold"><?= Format::e($proximoNumeroInscricao) ?></code>), reserva PcD obrigatória (RN09), trava de prazo (RN01) e controle de lotação de sala (RF05).
            </p>
        </div>

        <div class="flex flex-wrap gap-2">
            <?php if (!$prazoAberto): ?>
                <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-rose-50 border border-rose-300 text-rose-800 text-xs font-bold">
                    ⛔ Prazo Encerrado &gt; 5 dias (RN01)
                </span>
            <?php else: ?>
                <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-emerald-50 border border-emerald-300 text-emerald-800 text-xs font-bold">
                    ✓ Prazo de Cadastro Aberto (RN01)
                </span>
            <?php endif; ?>
        </div>
    </div>

    <?php if (!$prazoAberto): ?>
        <div class="bg-rose-50 border border-rose-300 rounded-xl p-4 text-xs text-rose-950 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <strong class="font-bold text-sm block">Bloqueio Automático de Prazo Ativo — Regra RN01</strong>
                <p class="mt-0.5">
                    O simulador de fase está em <strong>«<?= Format::e($fases[$faseAtual]['label']) ?>»</strong>. Conforme a <strong>RN01</strong>, não são permitidos novos cadastros administrativos após 5 dias do término das inscrições. Você pode submeter o formulário abaixo para demonstrar o bloqueio real no backend ou retornar para a Fase 1.
                </p>
            </div>
        </div>
    <?php endif; ?>

    <!-- Grid Principal: Cadastro de Candidato + Gestão de Locais/Salas -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">

        <!-- FORMULÁRIO DE CADASTRO DE CANDIDATO (RF04, RN01, RN02, RN09) -->
        <section class="lg:col-span-7 bg-white border border-slate-200 rounded-xl shadow-sm p-6 space-y-4">
            <div class="flex items-center justify-between border-b border-slate-200 pb-3">
                <div>
                    <h2 class="text-base font-bold text-navy-900">Ficha de Inscrição de Candidato (RF04)</h2>
                    <p class="text-xs text-slate-500">Próximo número gerado automaticamente (RN02): <strong class="font-mono-code text-navy-800"><?= Format::e($proximoNumeroInscricao) ?></strong></p>
                </div>
                <span class="font-mono-code text-xs px-2.5 py-1 rounded bg-slate-100 font-semibold text-slate-700">
                    <?= Format::e($proximoNumeroInscricao) ?>
                </span>
            </div>

            <form method="POST" action="?tab=inscricoes" class="space-y-4">
                <input type="hidden" name="action" value="cadastrar_candidato">

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="sm:col-span-2">
                        <label for="cand-nome" class="block text-xs font-semibold text-slate-700 mb-1">Nome Completo do Candidato *</label>
                        <input id="cand-nome" type="text" name="nome" required placeholder="Ex.: Fernanda Martins Oliveira" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-navy-700 focus:outline-none">
                    </div>

                    <div>
                        <label for="cand-cpf" class="block text-xs font-semibold text-slate-700 mb-1">CPF (11 dígitos) *</label>
                        <input id="cand-cpf" type="text" name="cpf" data-cpf-mask required placeholder="000.000.000-00" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-mono-code focus:border-navy-700 focus:outline-none">
                    </div>

                    <div>
                        <label for="cand-nasc" class="block text-xs font-semibold text-slate-700 mb-1">Data de Nascimento (Desempate RN06) *</label>
                        <input id="cand-nasc" type="date" name="data_nascimento" required value="1993-05-20" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-navy-700 focus:outline-none">
                    </div>

                    <div>
                        <label for="cand-email" class="block text-xs font-semibold text-slate-700 mb-1">E-mail Institucional / Pessoal *</label>
                        <input id="cand-email" type="email" name="email" required placeholder="candidato@email.com.br" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-navy-700 focus:outline-none">
                    </div>

                    <div>
                        <label for="cand-cargo" class="block text-xs font-semibold text-slate-700 mb-1">Cargo / Localidade Pretendida (RN09) *</label>
                        <select id="cand-cargo" name="cargo_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white">
                            <?php foreach ($cargos as $cg): ?>
                                <option value="<?= (int) $cg['id'] ?>">
                                    <?= Format::e($cg['nome'] . ' — ' . $cg['localidade']) ?> (<?= (int) $cg['vagas_totais'] ?> vagas + <?= (int) $cg['vagas_pcd'] ?> PcD)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div>
                        <label for="cand-local" class="block text-xs font-semibold text-slate-700 mb-1">Alocação Imediata de Sala (RF05)</label>
                        <select id="cand-local" name="local_prova_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white">
                            <option value="">Alocar posteriormente</option>
                            <?php foreach ($locaisProva as $lp): ?>
                                <?php $lotada = (int) $lp['ocupados'] >= (int) $lp['capacidade']; ?>
                                <option value="<?= (int) $lp['id'] ?>" <?= $lp['id'] === ($locaisProva[0]['id'] ?? 0) && !$lotada ? 'selected' : '' ?>>
                                    <?= Format::e($lp['nome_local'] . ' — ' . $lp['sala']) ?> (<?= (int) $lp['ocupados'] ?>/<?= (int) $lp['capacidade'] ?>)<?= $lotada ? ' [LOTADA]' : '' ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div>
                        <label for="cand-banco" class="block text-xs font-semibold text-slate-700 mb-1">Convênio Bancário / Taxa (RNF06)</label>
                        <div class="grid grid-cols-2 gap-2">
                            <select id="cand-banco" name="banco_codigo" class="rounded-lg border border-slate-300 px-2.5 py-2 text-xs bg-white">
                                <option value="001">001 — Banco do Brasil</option>
                                <option value="104">104 — Caixa (CEF)</option>
                            </select>
                            <select name="status_pagamento" aria-label="Status de Pagamento" class="rounded-lg border border-slate-300 px-2.5 py-2 text-xs bg-white">
                                <option value="pago">Guia Paga</option>
                                <option value="pendente">Pagamento Pendente</option>
                            </select>
                        </div>
                    </div>
                </div>

                <!-- Reserva de Vagas PcD (RF04 / RN09) -->
                <div class="rounded-lg border border-indigo-200 bg-indigo-50/50 p-4 space-y-3">
                    <label class="inline-flex items-center gap-2.5 cursor-pointer select-none">
                        <input id="check-pcd" type="checkbox" name="pcd" value="1" class="w-4 h-4 rounded border-slate-300 text-navy-900 focus:ring-navy-700">
                        <span class="text-xs sm:text-sm font-bold text-indigo-950">
                            Candidato concorre às vagas reservadas para Pessoa com Deficiência — PcD (RN09)
                        </span>
                    </label>

                    <div id="wrapper-tipo-deficiencia" class="hidden">
                        <label for="input-tipo-deficiencia" class="block text-xs font-bold text-indigo-950 mb-1">
                            Especificação da Deficiência e CID (Obrigatório para PcD — RF04) *
                        </label>
                        <input
                            id="input-tipo-deficiencia"
                            type="text"
                            name="tipo_deficiencia"
                            placeholder="Ex.: Deficiência Auditiva Bilateral Parcial (CID H90.3)"
                            class="w-full rounded-lg border border-indigo-300 bg-white px-3 py-2 text-sm focus:border-indigo-600 focus:outline-none"
                        >
                    </div>
                </div>

                <button
                    type="submit"
                    id="btn-cadastrar-candidato"
                    class="w-full py-2.5 px-4 rounded-lg text-sm font-bold transition cursor-pointer <?= ($podeInscrever && $prazoAberto)
                        ? 'bg-navy-900 hover:bg-navy-800 text-white shadow-sm'
                        : 'bg-rose-100 hover:bg-rose-200 text-rose-900 border border-rose-300' ?>"
                >
                    <?php if (!$podeInscrever): ?>
                        🔒 Confirmar Inscrição (Restrito ao Depto. de Seleção — Testar RNF01)
                    <?php elseif (!$prazoAberto): ?>
                        ⛔ Tentar Cadastrar Fora do Prazo (Testar Bloqueio RN01)
                    <?php else: ?>
                        Confirmar Inscrição e Gerar Protocolo <?= Format::e($proximoNumeroInscricao) ?>
                    <?php endif; ?>
                </button>
            </form>
        </section>

        <!-- GESTÃO DE LOCAIS DE PROVA E CAPACIDADE (RF05) -->
        <section class="lg:col-span-5 bg-white border border-slate-200 rounded-xl shadow-sm p-6 space-y-4 flex flex-col justify-between">
            <div class="space-y-4">
                <div class="border-b border-slate-200 pb-3">
                    <h2 class="text-base font-bold text-navy-900">Locais de Prova e Lotação (RF05)</h2>
                    <p class="text-xs text-slate-500">Controle automático de capacidade máxima por sala de aplicação.</p>
                </div>

                <div class="space-y-3">
                    <?php foreach ($locaisProva as $lp): ?>
                        <?php
                        $ocup = (int) $lp['ocupados'];
                        $cap = max(1, (int) $lp['capacidade']);
                        $pct = min(100, (int) round(($ocup / $cap) * 100));
                        $lotada = $ocup >= $cap;
                        ?>
                        <div class="border rounded-lg p-4 space-y-2 <?= $lotada ? 'border-rose-300 bg-rose-50/40' : 'border-slate-200 bg-slate-50/70' ?>">
                            <div class="flex items-start justify-between gap-2">
                                <div>
                                    <strong class="text-xs sm:text-sm font-bold text-navy-900 block"><?= Format::e($lp['nome_local']) ?></strong>
                                    <span class="text-xs text-slate-600"><?= Format::e($lp['bloco']) ?> • <strong><?= Format::e($lp['sala']) ?></strong> • Horário: <?= Format::e($lp['horario']) ?></span>
                                    <span class="block text-[11px] text-slate-500"><?= Format::e($lp['endereco']) ?></span>
                                </div>
                                <span class="font-mono-code text-xs font-bold px-2.5 py-1 rounded <?= $lotada ? 'bg-rose-700 text-white' : 'bg-navy-900 text-white' ?>">
                                    <?= $ocup ?>/<?= $cap ?>
                                </span>
                            </div>
                            <div class="w-full h-2 bg-slate-200 rounded-full overflow-hidden">
                                <div class="h-full transition-all <?= $lotada ? 'bg-rose-600' : 'bg-emerald-600' ?>" style="width: <?= $pct ?>%"></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Cadastrar Nova Sala (RF05) -->
            <form method="POST" action="?tab=inscricoes" class="pt-4 border-t border-slate-200 space-y-3">
                <input type="hidden" name="action" value="criar_local">
                <input type="hidden" name="edital_id" value="<?= (int) ($editalAtivo['id'] ?? 1) ?>">
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500">Cadastrar Nova Sala de Prova (RF05)</h3>

                <div class="grid grid-cols-2 gap-2.5">
                    <div class="col-span-2">
                        <input type="text" name="nome_local" placeholder="Centro Universitário de Brasília (CEUB)" required class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-xs">
                    </div>
                    <div>
                        <input type="text" name="bloco" placeholder="Bloco 1" required class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-xs">
                    </div>
                    <div>
                        <input type="text" name="sala" placeholder="Sala 105" required class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-xs">
                    </div>
                    <div>
                        <label class="block text-[11px] text-slate-500 mb-0.5">Capacidade Máx.</label>
                        <input type="number" name="capacidade" min="1" max="200" value="5" required class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-xs">
                    </div>
                    <div>
                        <label class="block text-[11px] text-slate-500 mb-0.5">Horário</label>
                        <input type="time" name="horario" value="14:00" required class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-xs">
                    </div>
                </div>

                <button
                    type="submit"
                    class="w-full py-2 px-3 rounded-lg text-xs font-bold transition cursor-pointer <?= $podeInscrever
                        ? 'bg-slate-800 hover:bg-navy-900 text-white'
                        : 'bg-slate-200 hover:bg-rose-100 text-slate-700 border border-slate-300' ?>"
                >
                    <?= $podeInscrever ? 'Adicionar Sala de Prova' : '🔒 Adicionar Sala (Testar RNF01)' ?>
                </button>
            </form>
        </section>
    </div>

    <!-- LISTAGEM DE INSCRITOS COM CPF MASCARADO (LGPD — RNF02) E REALOCAÇÃO DE SALA (RF05) -->
    <section class="bg-white border border-slate-200 rounded-xl shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
            <div>
                <h2 class="text-sm font-bold text-navy-900">Relação de Candidatos Inscritos e Salas Alocadas</h2>
                <p class="text-xs text-slate-500">Exibição protegida com mascaramento de CPF em conformidade com a LGPD (<strong>RNF02</strong>).</p>
            </div>
            <span class="font-mono-code text-xs px-2.5 py-1 rounded bg-slate-100 text-slate-700 font-semibold">
                Total: <?= count($candidatos) ?> candidato(s)
            </span>
        </div>

        <div class="overflow-x-auto table-scroll">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-slate-600 uppercase tracking-wider border-b border-slate-200">
                    <tr>
                        <th class="px-4 py-3">Inscrição</th>
                        <th class="px-4 py-3">Candidato</th>
                        <th class="px-4 py-3">CPF (LGPD RNF02)</th>
                        <th class="px-4 py-3">Cargo / Reserva PcD</th>
                        <th class="px-4 py-3">Taxa</th>
                        <th class="px-4 py-3">Alocação de Sala (RF05)</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php foreach ($candidatos as $c): ?>
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3 font-mono-code font-bold text-navy-800"><?= Format::e($c['numero_inscricao']) ?></td>
                            <td class="px-4 py-3">
                                <strong class="block text-slate-900"><?= Format::e($c['nome']) ?></strong>
                                <span class="text-slate-500"><?= Format::e($c['email']) ?> • Nasc.: <?= Format::dateBr($c['data_nascimento']) ?></span>
                            </td>
                            <td class="px-4 py-3 font-mono-code text-slate-700"><?= Format::maskCpf($c['cpf']) ?></td>
                            <td class="px-4 py-3">
                                <span class="block font-medium text-slate-800"><?= Format::e($c['cargo_nome']) ?> (<?= Format::e($c['cargo_localidade']) ?>)</span>
                                <?php if ((int) $c['pcd'] === 1): ?>
                                    <span class="inline-block mt-0.5 px-2 py-0.5 rounded bg-indigo-100 text-indigo-800 font-bold text-[10px]">
                                        PcD: <?= Format::e($c['tipo_deficiencia']) ?>
                                    </span>
                                <?php else: ?>
                                    <span class="text-slate-400 text-[11px]">Ampla Concorrência</span>
                                <?php endif; ?>
                            </td>
                            <td class="px-4 py-3">
                                <span class="px-2 py-0.5 rounded font-bold uppercase text-[10px] <?= $c['status_pagamento'] === 'pago' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' ?>">
                                    <?= Format::e($c['status_pagamento']) ?>
                                </span>
                            </td>
                            <td class="px-4 py-3">
                                <form method="POST" action="?tab=inscricoes" class="flex items-center gap-1.5">
                                    <input type="hidden" name="action" value="alocar_sala">
                                    <input type="hidden" name="candidato_id" value="<?= (int) $c['id'] ?>">
                                    <select name="local_prova_id" aria-label="Sala de Prova" class="rounded border border-slate-300 px-2 py-1 text-xs bg-white">
                                        <option value="">Sem sala alocada</option>
                                        <?php foreach ($locaisProva as $lp): ?>
                                            <option value="<?= (int) $lp['id'] ?>" <?= (int) $c['local_prova_id'] === (int) $lp['id'] ? 'selected' : '' ?>>
                                                <?= Format::e($lp['sala'] . ' — ' . $lp['bloco']) ?> (<?= (int) $lp['ocupados'] ?>/<?= (int) $lp['capacidade'] ?>)
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button
                                        type="submit"
                                        class="px-2.5 py-1 rounded text-xs font-semibold transition cursor-pointer <?= $podeInscrever
                                            ? 'bg-navy-900 hover:bg-navy-800 text-white'
                                            : 'bg-slate-200 text-slate-600' ?>"
                                    >
                                        Salvar
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>
