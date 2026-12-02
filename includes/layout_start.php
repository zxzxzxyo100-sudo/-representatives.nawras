<?php
/**
 * بداية غلاف الداشبورد — يتطلب تعريف:
 * $activePage, $docTitle, $breadcrumbs (اختياري), $pageTitle, $pageSubtitle (اختياري)
 */
$activePage   = $activePage   ?? '';
$breadcrumbs  = $breadcrumbs  ?? [];
$pageTitle    = $pageTitle    ?? '';
$pageSubtitle = $pageSubtitle ?? '';
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl" class="h-full">
<head>
<?php require __DIR__ . '/head.php'; ?>
</head>
<body class="h-full overflow-hidden bg-gray-100 font-sans text-gray-900 antialiased dark:bg-gray-950 dark:text-gray-100">

<div class="flex h-screen w-full overflow-hidden">
    <?php require __DIR__ . '/sidebar.php'; ?>

    <!-- المحتوى الرئيسي — يسار الشريط الجانبي في RTL -->
    <div class="flex min-w-0 flex-1 flex-col lg:mr-64">

        <?php require __DIR__ . '/header.php'; ?>

        <main class="flex-1 overflow-y-auto pb-20 lg:pb-6">
            <div class="mx-auto max-w-[1480px] px-4 py-5 sm:px-6 sm:py-6">

                <?php if ($pageTitle): ?>
                <div class="mb-5 flex items-center gap-4 rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-800 dark:bg-gray-900">
                    <img src="assets/img/logo.png" alt="" class="h-11 w-11 shrink-0 rounded-xl" width="44" height="44">
                    <div class="min-w-0">
                        <h1 class="truncate text-xl font-extrabold text-gray-900 sm:text-2xl dark:text-white"><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></h1>
                        <?php if ($pageSubtitle): ?>
                            <p class="mt-0.5 truncate text-sm font-medium text-gray-500 dark:text-gray-400"><?= htmlspecialchars($pageSubtitle, ENT_QUOTES, 'UTF-8') ?></p>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endif; ?>
