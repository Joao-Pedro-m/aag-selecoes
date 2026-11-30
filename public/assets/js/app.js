/**
 * AAG Seleções — Interações Vanilla JS
 * Regras suportadas no cliente:
 *  - RN03: Alternância dinâmica de Prova Objetiva vs. Prova Prática
 *  - RF04 / RN09: Obrigatoriedade dinâmica do campo Tipo de Deficiência (PcD)
 *  - RF06: Bloqueio automático de respostas/notas quando candidato está Ausente
 *  - RN11: Exibição condicional do Novo Gabarito no formulário de Recursos
 *  - RNF05: Impressão padronizada no Portal do Candidato
 */
document.addEventListener('DOMContentLoaded', () => {
    // 1. RN03: Tipo de Prova (Objetiva vs Prática) na aba Editais, Cargos e Provas
    const selectTipoProva = document.getElementById('select-tipo-prova');
    const camposObjetiva = document.getElementById('campos-prova-objetiva');
    const avisoPratica = document.getElementById('aviso-prova-pratica');
    const selectCaraterProva = document.getElementById('select-carater-prova');

    if (selectTipoProva && camposObjetiva && avisoPratica) {
        const atualizarTipoProva = () => {
            const isPratica = selectTipoProva.value === 'pratica';
            camposObjetiva.classList.toggle('hidden', isPratica);
            avisoPratica.classList.toggle('hidden', !isPratica);

            camposObjetiva.querySelectorAll('input').forEach((input) => {
                input.disabled = isPratica;
                if (isPratica) {
                    input.removeAttribute('required');
                }
            });

            if (isPratica && selectCaraterProva) {
                selectCaraterProva.value = 'classificatoria';
            }
        };

        selectTipoProva.addEventListener('change', atualizarTipoProva);
        atualizarTipoProva();
    }

    // 2. RF04 / RN09: Checkbox PcD torna obrigatório o campo Tipo de Deficiência
    const checkboxPcd = document.getElementById('check-pcd');
    const wrapperDeficiencia = document.getElementById('wrapper-tipo-deficiencia');
    const inputDeficiencia = document.getElementById('input-tipo-deficiencia');

    if (checkboxPcd && wrapperDeficiencia && inputDeficiencia) {
        const atualizarPcd = () => {
            const marcado = checkboxPcd.checked;
            wrapperDeficiencia.classList.toggle('hidden', !marcado);
            if (marcado) {
                inputDeficiencia.setAttribute('required', 'required');
            } else {
                inputDeficiencia.removeAttribute('required');
                inputDeficiencia.value = '';
            }
        };

        checkboxPcd.addEventListener('change', atualizarPcd);
        atualizarPcd();
    }

    // 3. Máscara amigável de CPF em campos de entrada
    document.querySelectorAll('[data-cpf-mask]').forEach((input) => {
        input.addEventListener('input', (e) => {
            let v = e.target.value.replace(/\D/g, '').slice(0, 11);
            if (v.length > 9) {
                v = v.replace(/(\d{3})(\d{3})(\d{3})(\d{1,2})/, '$1.$2.$3-$4');
            } else if (v.length > 6) {
                v = v.replace(/(\d{3})(\d{3})(\d{1,3})/, '$1.$2.$3');
            } else if (v.length > 3) {
                v = v.replace(/(\d{3})(\d{1,3})/, '$1.$2');
            }
            e.target.value = v;
        });
    });

    // 4. RF06: Alternância Presente / Ausente bloqueia respostas e nota prática na linha do candidato
    document.querySelectorAll('[data-presenca-select]').forEach((select) => {
        const formId = select.getAttribute('data-presenca-select');
        const container = document.getElementById('inputs-cand-' + formId);
        const badgeAusente = document.getElementById('aviso-ausente-' + formId);

        const syncPresenca = () => {
            const isAusente = select.value === 'ausente';
            if (container) {
                container.classList.toggle('opacity-40', isAusente);
                container.classList.toggle('pointer-events-none', isAusente);
                container.querySelectorAll('select, input').forEach((el) => {
                    el.disabled = isAusente;
                });
            }
            if (badgeAusente) {
                badgeAusente.classList.toggle('hidden', !isAusente);
            }
        };

        select.addEventListener('change', syncPresenca);
        syncPresenca();
    });

    // 5. RN11: Exibir seletor de Novo Gabarito apenas quando decisão = deferido_alterar
    const selectDecisaoRecurso = document.getElementById('select-decisao-recurso');
    const wrapperNovoGabarito = document.getElementById('wrapper-novo-gabarito');
    const selectNovoGabarito = document.getElementById('select-novo-gabarito');

    if (selectDecisaoRecurso && wrapperNovoGabarito && selectNovoGabarito) {
        const syncDecisao = () => {
            const alterar = selectDecisaoRecurso.value === 'deferido_alterar';
            wrapperNovoGabarito.classList.toggle('hidden', !alterar);
            if (alterar) {
                selectNovoGabarito.setAttribute('required', 'required');
            } else {
                selectNovoGabarito.removeAttribute('required');
            }
        };

        selectDecisaoRecurso.addEventListener('change', syncDecisao);
        syncDecisao();
    }

    // 6. RNF05: Botões de impressão padronizada
    document.querySelectorAll('[data-print-doc]').forEach((btn) => {
        btn.addEventListener('click', () => {
            window.print();
        });
    });
});
