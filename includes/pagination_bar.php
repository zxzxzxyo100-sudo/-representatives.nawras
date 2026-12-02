<?php
/**
 * شريط ترقيم الصفحات القابل لإعادة الاستخدام.
 * يعتمد على نفس المُعرّفات التي يقرأها assets/js/dashboard.js.
 * يُعرض فقط عند وجود سجلات (مرّر $total).
 */
$pagTotal = isset($total) ? (int) $total : 0;
if ($pagTotal <= 0) {
    return;
}
?>
<div id="pagination-bar" class="flex flex-col items-center justify-between gap-3 border-t border-gray-100 px-5 py-4 sm:flex-row dark:border-gray-800">
    <p id="pagination-info" class="text-xs font-medium text-gray-500 dark:text-gray-400"></p>
    <div class="flex items-center gap-2">
        <button id="page-prev" type="button"
                class="rounded-xl border border-gray-200 px-3 py-2 text-sm font-bold text-gray-600 transition hover:border-brand hover:text-brand disabled:cursor-not-allowed disabled:opacity-40 dark:border-gray-700 dark:text-gray-300">
            ‹ السابق
        </button>
        <span id="page-indicator" class="min-w-[64px] text-center text-sm font-bold text-gray-700 dark:text-gray-200">1 / 1</span>
        <button id="page-next" type="button"
                class="rounded-xl border border-gray-200 px-3 py-2 text-sm font-bold text-gray-600 transition hover:border-brand hover:text-brand disabled:cursor-not-allowed disabled:opacity-40 dark:border-gray-700 dark:text-gray-300">
            التالي ›
        </button>
    </div>
</div>
