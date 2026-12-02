<?php
$breadcrumbs = $breadcrumbs ?? [];
?>
<header class="sticky top-0 z-20 flex h-16 shrink-0 items-center gap-4 border-b border-gray-200 bg-white/95 px-4 backdrop-blur-sm sm:px-6 dark:border-gray-800 dark:bg-gray-900/95">
    <!-- زر فتح القائمة (جوال) + فتات التنقل -->
    <div class="flex min-w-0 flex-1 items-center gap-3">
        <button type="button" id="sidebar-toggle"
            class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border border-gray-200 text-gray-600 transition hover:bg-gray-50 lg:hidden dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-800"
            aria-label="فتح القائمة">
            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
        </button>

        <?php if ($breadcrumbs): ?>
        <nav class="hidden min-w-0 items-center gap-1.5 text-sm text-gray-500 sm:flex dark:text-gray-400" aria-label="مسار التنقّل">
            <?php foreach ($breadcrumbs as $i => $crumb): ?>
                <?php if ($i > 0): ?><span class="text-gray-300 dark:text-gray-600">/</span><?php endif; ?>
                <?php if (!empty($crumb['url'])): ?>
                    <a href="<?= htmlspecialchars($crumb['url'], ENT_QUOTES, 'UTF-8') ?>" class="truncate hover:text-brand"><?= htmlspecialchars($crumb['label'], ENT_QUOTES, 'UTF-8') ?></a>
                <?php else: ?>
                    <span class="truncate font-bold text-gray-800 dark:text-gray-100"><?= htmlspecialchars($crumb['label'], ENT_QUOTES, 'UTF-8') ?></span>
                <?php endif; ?>
            <?php endforeach; ?>
        </nav>
        <?php endif; ?>
    </div>
</header>
