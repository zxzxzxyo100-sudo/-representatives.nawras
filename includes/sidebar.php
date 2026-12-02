<?php
$activePage = $activePage ?? '';
$userInitial = mb_substr(current_admin_username(), 0, 1);
$userName    = current_admin_username();
$userRole    = current_admin_role() === 'admin' ? 'مدير' : 'محرر';

$navLink = function (string $href, string $label, string $icon, bool $active) {
    $base = 'flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-semibold transition-colors whitespace-nowrap';
    $cls  = $active
        ? "$base bg-blue-50 text-brand dark:bg-blue-950/50 dark:text-blue-300"
        : "$base text-gray-600 hover:bg-gray-100 hover:text-gray-900 dark:text-gray-400 dark:hover:bg-gray-800 dark:hover:text-gray-100";
    echo '<a href="' . htmlspecialchars($href, ENT_QUOTES, 'UTF-8') . '" class="' . $cls . '">';
    echo '<span class="shrink-0">' . $icon . '</span>';
    echo '<span>' . htmlspecialchars($label, ENT_QUOTES, 'UTF-8') . '</span>';
    echo '</a>';
};

$homeIcon    = '<svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 9.5L12 3l9 6.5V20a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V9.5z"/><path stroke-linecap="round" stroke-linejoin="round" d="M9 21V12h6v9"/></svg>';
$usersIcon   = '<svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path stroke-linecap="round" stroke-linejoin="round" d="M23 21v-2a4 4 0 0 0-3-3.87"/><path stroke-linecap="round" stroke-linejoin="round" d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>';
$truckIcon   = '<svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="5.5" cy="17" r="2.5"/><circle cx="18.5" cy="17" r="2.5"/><path stroke-linecap="round" stroke-linejoin="round" d="M8 17h7M5.5 14.5V11a2 2 0 0 1 2-2h2l2-3h3l1 4h2a2 2 0 0 1 2 2v4.5"/></svg>';
$shieldIcon  = '<svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path stroke-linecap="round" stroke-linejoin="round" d="M9.5 12.5l1.8 1.8 3.2-3.6"/></svg>';

$showUsersLink       = is_admin_role();
$applicantsOpen      = in_array($activePage, ['applicants', 'want_to_work', 'not_interested']);
$representativesOpen = in_array($activePage, ['representatives', 'stopped', 'debts']);

// مساعد لرسم مجموعة منسدلة في الشريط
$navGroup = function (string $toggleId, string $submenuId, string $chevronId, string $icon, string $label, bool $open, callable $items) {
    $btnCls = 'flex w-full items-center justify-between gap-3 rounded-xl px-3 py-2.5 text-sm font-semibold transition-colors whitespace-nowrap '
        . ($open ? 'bg-blue-50 text-brand dark:bg-blue-950/50 dark:text-blue-300'
                 : 'text-gray-600 hover:bg-gray-100 hover:text-gray-900 dark:text-gray-400 dark:hover:bg-gray-800 dark:hover:text-gray-100');
    echo '<div>';
    echo '<button type="button" id="' . $toggleId . '" class="' . $btnCls . '">';
    echo '<span class="flex items-center gap-3">' . $icon . '<span>' . htmlspecialchars($label, ENT_QUOTES, 'UTF-8') . '</span></span>';
    echo '<svg class="h-4 w-4 transition-transform duration-200 ' . ($open ? 'rotate-180' : '') . '" id="' . $chevronId . '" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>';
    echo '</button>';
    echo '<div id="' . $submenuId . '" class="' . ($open ? '' : 'hidden') . ' mt-1 flex flex-col gap-0.5 pr-4 border-r-2 border-blue-100 dark:border-blue-900/40 mr-4">';
    $items();
    echo '</div>';
    echo '</div>';
};
?>

<!-- القائمة الجانبية — سطح المكتب -->
<aside id="sidebar"
    class="fixed inset-y-0 right-0 z-40 hidden w-64 flex-col border-l border-gray-200 bg-white shadow-sm lg:flex dark:border-gray-800 dark:bg-gray-900"
    aria-label="القائمة الجانبية">

    <!-- الشعار -->
    <div class="flex h-16 shrink-0 items-center gap-3 border-b border-gray-100 px-5 dark:border-gray-800">
        <img src="assets/img/logo.png" alt="" class="h-9 w-9 rounded-lg" width="36" height="36">
        <div class="min-w-0">
            <p class="truncate text-sm font-extrabold text-brand">captain</p>
            <p class="truncate text-[11px] text-gray-500 dark:text-gray-400">لوحة الإدارة</p>
        </div>
    </div>

    <!-- روابط التنقل -->
    <nav class="flex flex-1 flex-col gap-1 overflow-y-auto px-3 py-4">
        <?php $navLink('index.php', 'الصفحة الرئيسية', $homeIcon, $activePage === 'home'); ?>

        <?php $navGroup('applicants-toggle', 'applicants-submenu', 'applicants-chevron', $usersIcon, 'المتقدمون', $applicantsOpen, function () use ($navLink, $activePage) {
            $navLink('applicants.php',     'المتقدمون',        '', $activePage === 'applicants');
            $navLink('want_to_work.php',   'يريدون العمل',    '', $activePage === 'want_to_work');
            $navLink('not_interested.php', 'لا يريدون العمل', '', $activePage === 'not_interested');
        }); ?>

        <?php $navGroup('representatives-toggle', 'representatives-submenu', 'representatives-chevron', $truckIcon, 'المناديب', $representativesOpen, function () use ($navLink, $activePage) {
            $navLink('representatives.php', 'المناديب',            '', $activePage === 'representatives');
            $navLink('stopped.php',         'المتوقفون عن العمل', '', $activePage === 'stopped');
            if (can_view_debts()) $navLink('debts.php', 'ديون المناديب', '', $activePage === 'debts');
        }); ?>
    </nav>

    <!-- قسم أسفل الشريط: المستخدمون + بطاقة اليوزر -->
    <div class="border-t border-gray-100 px-3 py-3 dark:border-gray-800">
        <?php if ($showUsersLink): ?>
        <?php $navLink('users.php', 'المستخدمون', $shieldIcon, $activePage === 'users'); ?>
        <?php endif; ?>

        <!-- بطاقة اليوزر -->
        <div class="relative mt-2">
            <button type="button" id="user-menu-btn"
                    class="flex w-full items-center gap-3 rounded-xl px-3 py-2.5 transition hover:bg-gray-50 dark:hover:bg-gray-800">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-brand text-sm font-bold text-white">
                    <?= htmlspecialchars($userInitial, ENT_QUOTES, 'UTF-8') ?>
                </span>
                <div class="min-w-0 flex-1 text-right">
                    <p class="truncate text-sm font-semibold text-gray-900 dark:text-white"><?= htmlspecialchars($userName, ENT_QUOTES, 'UTF-8') ?></p>
                    <p class="text-xs text-gray-500 dark:text-gray-400"><?= htmlspecialchars($userRole, ENT_QUOTES, 'UTF-8') ?></p>
                </div>
                <svg class="h-4 w-4 shrink-0 text-gray-400 transition-transform duration-200" id="user-menu-chevron" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
            </button>

            <!-- قائمة المستخدم (تفتح للأعلى) -->
            <div id="user-menu-dropdown"
                 class="hidden absolute bottom-full right-0 left-0 mb-1 overflow-hidden rounded-xl border border-gray-200 bg-white shadow-lg dark:border-gray-700 dark:bg-gray-800">
                <!-- الوضع الليلي -->
                <label class="flex cursor-pointer items-center justify-between px-4 py-3 hover:bg-gray-50 dark:hover:bg-gray-700/50">
                    <span class="flex items-center gap-3 text-sm font-semibold text-gray-700 dark:text-gray-200">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg>
                        الوضع الليلي
                    </span>
                    <span class="relative inline-flex h-5 w-9 items-center">
                        <input type="checkbox" id="theme-switch-input" class="peer sr-only">
                        <span class="h-5 w-9 rounded-full bg-gray-200 transition peer-checked:bg-brand dark:bg-gray-600"></span>
                        <span class="absolute right-0.5 h-4 w-4 rounded-full bg-white shadow transition peer-checked:-translate-x-4"></span>
                    </span>
                </label>
                <div class="border-t border-gray-100 dark:border-gray-700"></div>
                <!-- تغيير كلمة المرور -->
                <a href="profile.php" class="flex items-center gap-3 px-4 py-3 text-sm font-semibold text-gray-700 hover:bg-gray-50 dark:text-gray-200 dark:hover:bg-gray-700/50">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="3" y="11" width="18" height="11" rx="2"/><path stroke-linecap="round" stroke-linejoin="round" d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                    تغيير كلمة المرور
                </a>
                <div class="border-t border-gray-100 dark:border-gray-700"></div>
                <!-- تسجيل الخروج -->
                <a href="logout.php" class="flex items-center gap-3 px-4 py-3 text-sm font-semibold text-red-600 hover:bg-red-50 dark:text-red-400 dark:hover:bg-red-950/30">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path stroke-linecap="round" stroke-linejoin="round" d="M16 17l5-5-5-5"/><path stroke-linecap="round" stroke-linejoin="round" d="M21 12H9"/></svg>
                    تسجيل الخروج
                </a>
            </div>
        </div>
    </div>
</aside>

<!-- درج الجوال -->
<div id="sidebar-backdrop" class="fixed inset-0 z-40 hidden bg-black/50 lg:hidden" aria-hidden="true"></div>
<aside id="sidebar-mobile"
    class="fixed inset-y-0 right-0 z-50 flex w-64 translate-x-full flex-col border-l border-gray-200 bg-white shadow-xl transition-transform duration-300 lg:hidden dark:border-gray-800 dark:bg-gray-900"
    aria-label="قائمة الجوال">
    <div class="flex h-16 shrink-0 items-center justify-between border-b border-gray-100 px-5 dark:border-gray-800">
        <div class="flex items-center gap-3">
            <img src="assets/img/logo.png" alt="" class="h-9 w-9 rounded-lg" width="36" height="36">
            <span class="text-sm font-extrabold text-brand">captain</span>
        </div>
        <button type="button" id="sidebar-close" class="rounded-lg p-2 text-gray-500 hover:bg-gray-100 dark:hover:bg-gray-800" aria-label="إغلاق القائمة">
            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M6 18L18 6M6 6l12 12"/></svg>
        </button>
    </div>

    <nav class="flex flex-1 flex-col gap-1 overflow-y-auto px-3 py-4">
        <?php $navLink('index.php', 'الصفحة الرئيسية', $homeIcon, $activePage === 'home'); ?>

        <?php $navGroup('applicants-toggle-mobile', 'applicants-submenu-mobile', 'applicants-chevron-mobile', $usersIcon, 'المتقدمون', $applicantsOpen, function () use ($navLink, $activePage) {
            $navLink('applicants.php',     'المتقدمون',        '', $activePage === 'applicants');
            $navLink('want_to_work.php',   'يريدون العمل',    '', $activePage === 'want_to_work');
            $navLink('not_interested.php', 'لا يريدون العمل', '', $activePage === 'not_interested');
        }); ?>

        <?php $navGroup('representatives-toggle-mobile', 'representatives-submenu-mobile', 'representatives-chevron-mobile', $truckIcon, 'المناديب', $representativesOpen, function () use ($navLink, $activePage) {
            $navLink('representatives.php', 'المناديب',            '', $activePage === 'representatives');
            $navLink('stopped.php',         'المتوقفون عن العمل', '', $activePage === 'stopped');
            if (can_view_debts()) $navLink('debts.php', 'ديون المناديب', '', $activePage === 'debts');
        }); ?>
    </nav>

    <!-- أسفل درج الجوال -->
    <div class="border-t border-gray-100 px-3 py-3 dark:border-gray-800">
        <?php if ($showUsersLink): ?>
        <?php $navLink('users.php', 'المستخدمون', $shieldIcon, $activePage === 'users'); ?>
        <?php endif; ?>
        <div class="mt-2 flex items-center gap-3 rounded-xl px-3 py-2.5">
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-brand text-sm font-bold text-white">
                <?= htmlspecialchars($userInitial, ENT_QUOTES, 'UTF-8') ?>
            </span>
            <div class="min-w-0">
                <p class="truncate text-sm font-semibold text-gray-900 dark:text-white"><?= htmlspecialchars($userName, ENT_QUOTES, 'UTF-8') ?></p>
                <p class="text-xs text-gray-500 dark:text-gray-400"><?= htmlspecialchars($userRole, ENT_QUOTES, 'UTF-8') ?></p>
            </div>
        </div>
        <a href="logout.php" class="mt-1 flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-semibold text-red-600 hover:bg-red-50 dark:text-red-400 dark:hover:bg-red-950/30">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path stroke-linecap="round" stroke-linejoin="round" d="M16 17l5-5-5-5"/><path stroke-linecap="round" stroke-linejoin="round" d="M21 12H9"/></svg>
            تسجيل الخروج
        </a>
    </div>
</aside>

<!-- شريط سفلي للجوال -->
<nav class="fixed inset-x-0 bottom-0 z-30 flex border-t border-gray-200 bg-white px-2 py-2 lg:hidden dark:border-gray-800 dark:bg-gray-900" style="padding-bottom:max(0.5rem,env(safe-area-inset-bottom))">
    <?php
    $bottomLink = function (string $href, string $label, string $emoji, bool $active) {
        $cls = $active
            ? 'flex flex-1 flex-col items-center gap-0.5 rounded-lg bg-blue-50 py-2 text-[11px] font-bold text-brand dark:bg-blue-950/40'
            : 'flex flex-1 flex-col items-center gap-0.5 rounded-lg py-2 text-[11px] font-semibold text-gray-500 dark:text-gray-400';
        echo '<a href="' . htmlspecialchars($href, ENT_QUOTES, 'UTF-8') . '" class="' . $cls . '"><span class="text-lg leading-none">' . $emoji . '</span><span>' . htmlspecialchars($label, ENT_QUOTES, 'UTF-8') . '</span></a>';
    };
    $bottomLink('index.php',           'الرئيسية',  '🏠', $activePage === 'home');
    $bottomLink('applicants.php',      'المتقدمون', '📋', $applicantsOpen);
    $bottomLink('representatives.php', 'المناديب',  '🛵', $representativesOpen);
    if ($showUsersLink) {
        $bottomLink('users.php', 'المستخدمون', '👤', $activePage === 'users');
    }
    ?>
</nav>
