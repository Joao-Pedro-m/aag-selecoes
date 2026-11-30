<?php

declare(strict_types=1);

use App\Support\Format;
?>
    </main>

    <!-- RODAPÉ INSTITUCIONAL + BOTÃO DISCRETO DE RESET DEMO -->
    <footer class="bg-white border-t border-slate-200 mt-10 no-print">
        <div class="max-w-7xl mx-auto px-4 py-4 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-slate-500">
            <div class="flex flex-wrap items-center gap-2">
                <strong class="text-navy-900 font-bold">AAG Seleções</strong>
                <span>•</span>
                <span>Protótipo Acadêmico de Engenharia de Requisitos (PHP 8.2+ &amp; SQLite PDO)</span>
                <span>•</span>
                <span class="font-mono-code text-[11px] bg-slate-100 px-2 py-0.5 rounded text-slate-600">LGPD RNF02 | Auditoria RNF03</span>
            </div>

            <form
                method="POST"
                action="?tab=dashboard"
                onsubmit="return confirm('Deseja restaurar o banco SQLite ao estado inicial de demonstração? Todos os cadastros e recursos de teste criados serão redefinidos.');"
            >
                <input type="hidden" name="action" value="reset_demo">
                <button
                    type="submit"
                    id="btn-reset-demo"
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-md border border-slate-300 bg-slate-50 hover:bg-rose-50 hover:border-rose-300 hover:text-rose-700 text-slate-600 font-medium transition cursor-pointer"
                    title="Restaura o arquivo database.sqlite ao estado inicial antes da apresentação"
                >
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0l3.181 3.183a8.25 8.25 0 0013.803-3.7M4.031 9.865a8.25 8.25 0 0113.803-3.7l3.181 3.182m0-4.991v4.99"/></svg>
                    <span>Resetar Dados Demo</span>
                </button>
            </form>
        </div>
    </footer>

    <script src="/assets/js/app.js"></script>
</body>
</html>
