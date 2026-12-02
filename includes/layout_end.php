            </div>
        </main>
    </div>
</div>

<!-- نافذة سجل النشاط — مشتركة في كل الصفحات -->
<div id="log-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/40 p-4">
    <div class="flex w-full max-w-lg flex-col rounded-2xl border border-gray-200 bg-white shadow-xl dark:border-gray-700 dark:bg-gray-900" style="max-height:85vh">
        <div class="flex shrink-0 items-center justify-between border-b border-gray-100 p-5 dark:border-gray-800">
            <div>
                <h3 class="text-base font-extrabold text-gray-900 dark:text-white">سجل النشاط</h3>
                <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400" id="log-modal-name"></p>
            </div>
            <button type="button" id="log-modal-close" class="rounded-lg p-1 text-gray-400 transition hover:text-gray-600 dark:hover:text-gray-200">✕</button>
        </div>
        <div id="log-modal-body" class="flex-1 overflow-y-auto px-5 py-4">
            <p class="text-center text-sm text-gray-400">جارٍ التحميل...</p>
        </div>
    </div>
</div>

<?php $dashboardJsPath = __DIR__ . '/../assets/js/dashboard.js'; ?>
<script src="assets/js/dashboard.js?v=<?= file_exists($dashboardJsPath) ? filemtime($dashboardJsPath) : time() ?>"></script>
</body>
</html>
