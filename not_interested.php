<?php
require_once __DIR__ . '/includes/auth.php';
require_login();
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/helpers.php';

$pdo = get_db();

$cityFilter = admin_city_filter();
$cityAnd    = $cityFilter !== null ? " AND city = :city" : "";

$stmt = $pdo->prepare(
    "SELECT id, city, source, submitted_at, full_name, phone, called_at
     FROM applicants
     WHERE wants_work = 0{$cityAnd}
     ORDER BY id DESC"
);
$cityFilter !== null ? $stmt->execute([':city' => $cityFilter]) : $stmt->execute();
$list = $stmt->fetchAll();

$total = count($list);

$cities = [];
foreach ($list as $r) {
    $cities[$r['city']] = true;
}
ksort($cities);
$cities = array_keys($cities);

$activePage   = 'not_interested';
$docTitle     = 'لا يريدون العمل — captain';
$breadcrumbs  = [
    ['label' => 'الصفحة الرئيسية', 'url' => 'index.php'],
    ['label' => 'المتقدمون', 'url' => 'applicants.php'],
    ['label' => 'لا يريدون العمل', 'url' => null],
];
$pageTitle    = 'المتقدمون الذين لا يريدون العمل';
$pageSubtitle = 'تم التواصل معهم وأفادوا بعدم رغبتهم في العمل';

require __DIR__ . '/includes/layout_start.php';
?>

<div class="overflow-hidden rounded-2xl border border-red-200 bg-white shadow-sm dark:border-red-900/40 dark:bg-gray-900">
    <div class="flex items-center justify-between gap-3 border-b border-red-100 bg-red-50 p-4 dark:border-red-900/30 dark:bg-red-950/20">
        <h2 class="text-base font-extrabold text-red-700 dark:text-red-400">لا يريدون العمل (<?= $total ?>)</h2>
        <p class="text-xs text-red-500 dark:text-red-400">تم التواصل معهم وأفادوا بعدم رغبتهم في العمل</p>
    </div>

    <?php require __DIR__ . '/includes/filter_bar.php'; ?>

    <!-- جدول سطح المكتب -->
    <div class="hidden overflow-x-auto md:block">
        <table class="w-full border-collapse text-sm" data-filter-table>
            <thead>
                <tr class="border-b border-red-100 bg-red-50/50 text-red-700 dark:border-red-900/30 dark:bg-red-950/10 dark:text-red-400">
                    <th class="px-4 py-3 text-center font-bold">#</th>
                    <th class="px-4 py-3 text-center font-bold">المدينة</th>
                    <th class="px-4 py-3 text-center font-bold">المصدر</th>
                    <th class="px-4 py-3 text-center font-bold">الاسم الثلاثي</th>
                    <th class="px-4 py-3 text-center font-bold">رقم الهاتف</th>
                    <th class="px-4 py-3 text-center font-bold">تاريخ التقديم</th>
                    <th class="px-4 py-3 text-center font-bold">تاريخ التواصل</th>
                    <th class="px-4 py-3 text-center font-bold">السجل</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                <?php foreach ($list as $i => $r): ?>
                <tr class="<?= $i % 2 === 0 ? 'bg-white dark:bg-gray-900' : 'bg-red-50/20 dark:bg-red-950/10' ?> hover:bg-red-50/40"
                    data-city="<?= htmlspecialchars($r['city'], ENT_QUOTES, 'UTF-8') ?>"
                    data-source="<?= htmlspecialchars((string) $r['source'], ENT_QUOTES, 'UTF-8') ?>"
                    data-date="<?= htmlspecialchars(applicant_date_key($r['submitted_at']), ENT_QUOTES, 'UTF-8') ?>"
                    data-search="<?= htmlspecialchars(mb_strtolower(trim($r['full_name'] . ' ' . $r['phone'])), ENT_QUOTES, 'UTF-8') ?>">
                    <td class="px-4 py-3 text-center text-gray-400"><?= $i + 1 ?></td>
                    <td class="px-4 py-3 text-center"><?= htmlspecialchars($r['city'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td class="px-4 py-3 text-center"><?= source_badge($r['source']) ?></td>
                    <td class="px-4 py-3 text-center font-medium"><?= htmlspecialchars($r['full_name'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td class="px-4 py-3 text-center whitespace-nowrap" dir="ltr"><?= htmlspecialchars($r['phone'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td class="px-4 py-3 text-center whitespace-nowrap"><?= htmlspecialchars(format_date_arabic($r['submitted_at']), ENT_QUOTES, 'UTF-8') ?></td>
                    <td class="px-4 py-3 text-center whitespace-nowrap"><?= htmlspecialchars(format_date_arabic($r['called_at']), ENT_QUOTES, 'UTF-8') ?></td>
                    <td class="px-4 py-3 text-center">
                        <button type="button"
                                class="js-open-log-modal inline-flex items-center gap-1 rounded-lg border border-gray-200 px-2 py-1 text-xs text-gray-500 transition hover:border-brand hover:bg-blue-50 hover:text-brand dark:border-gray-700 dark:hover:text-blue-300"
                                data-id="<?= (int) $r['id'] ?>"
                                data-name="<?= htmlspecialchars($r['full_name'], ENT_QUOTES, 'UTF-8') ?>"
                                title="سجل النشاط">
                            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 1 1-2.64-6.36"/><path stroke-linecap="round" stroke-linejoin="round" d="M21 3v4h-4"/></svg>
                        </button>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <?php if ($total === 0): ?>
        <p class="px-6 py-12 text-center text-sm text-gray-500 dark:text-gray-400">
            لا يوجد متقدمون في هذه القائمة بعد.
        </p>
    <?php endif; ?>

    <p id="empty-filter-msg" class="hidden px-6 py-8 text-center text-sm text-gray-500 dark:text-gray-400">
        لا توجد نتائج مطابقة لبحثك أو الفلتر الحالي.
    </p>

    <!-- بطاقات الجوال -->
    <div class="flex flex-col gap-3 p-4 md:hidden">
        <?php foreach ($list as $r): ?>
        <div class="rounded-xl border border-red-100 bg-white px-4 py-3 dark:border-red-900/30 dark:bg-gray-800" data-filter-card
             data-city="<?= htmlspecialchars($r['city'], ENT_QUOTES, 'UTF-8') ?>"
             data-source="<?= htmlspecialchars((string) $r['source'], ENT_QUOTES, 'UTF-8') ?>"
             data-date="<?= htmlspecialchars(applicant_date_key($r['submitted_at']), ENT_QUOTES, 'UTF-8') ?>"
             data-search="<?= htmlspecialchars(mb_strtolower(trim($r['full_name'] . ' ' . $r['phone'])), ENT_QUOTES, 'UTF-8') ?>">
            <p class="font-bold text-gray-900 dark:text-white"><?= htmlspecialchars($r['full_name'], ENT_QUOTES, 'UTF-8') ?></p>
            <p class="mt-0.5 text-xs text-gray-500"><?= htmlspecialchars($r['city'], ENT_QUOTES, 'UTF-8') ?> · <span dir="ltr"><?= htmlspecialchars($r['phone'], ENT_QUOTES, 'UTF-8') ?></span></p>
            <p class="mt-1"><?= source_badge($r['source']) ?></p>
            <p class="mt-1 text-xs text-gray-400">تاريخ التواصل: <?= htmlspecialchars(format_date_arabic($r['called_at']), ENT_QUOTES, 'UTF-8') ?></p>
        </div>
        <?php endforeach; ?>
        <?php if ($total === 0): ?>
            <p class="py-6 text-center text-sm text-gray-500">لا يوجد متقدمون في هذه القائمة بعد.</p>
        <?php endif; ?>
        <p id="empty-filter-msg-cards" class="hidden py-6 text-center text-sm text-gray-500">لا توجد نتائج مطابقة.</p>
    </div>

    <?php require __DIR__ . '/includes/pagination_bar.php'; ?>
</div>

<?php require __DIR__ . '/includes/layout_end.php'; ?>
