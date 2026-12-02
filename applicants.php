<?php
require_once __DIR__ . '/includes/auth.php';
require_login();
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/helpers.php';

$pdo = get_db();
$token = csrf_token();

$cityFilter = admin_city_filter();
$cityAnd    = $cityFilter !== null ? " AND city = :city" : "";

$stmt = $pdo->prepare(
    "SELECT id, city, source, submitted_at, full_name, phone, has_transport, known_areas, delivery_experience, has_smartphone,
            is_contacted, wants_work, delegate_code
     FROM applicants
     WHERE (delegate_code IS NULL OR delegate_code = '') AND wants_work IS NULL{$cityAnd}
     ORDER BY id DESC"
);
$cityFilter !== null ? $stmt->execute([':city' => $cityFilter]) : $stmt->execute();
$applicants = $stmt->fetchAll();

$total = count($applicants);

$stmt2 = $pdo->prepare(
    "SELECT id, city, submitted_at, full_name, phone, called_at
     FROM applicants
     WHERE wants_work = 0{$cityAnd}
     ORDER BY id DESC"
);
$cityFilter !== null ? $stmt2->execute([':city' => $cityFilter]) : $stmt2->execute();
$notInterested = $stmt2->fetchAll();

$cities = [];
foreach ($applicants as $a) {
    $cities[$a['city']] = true;
}
ksort($cities);

$lastSync = $pdo->query('SELECT synced_at, rows_synced, status FROM sync_log ORDER BY id DESC LIMIT 1')->fetch();

$activePage   = 'applicants';
$docTitle     = 'المتقدمون — captain';
$breadcrumbs  = [
    ['label' => 'الصفحة الرئيسية', 'url' => 'index.php'],
    ['label' => 'المندوبون', 'url' => 'representatives.php'],
    ['label' => 'المتقدمون', 'url' => null],
];
$pageTitle    = 'لوحة تحكم المتقدمين';
$pageSubtitle = 'المندوبون';

require __DIR__ . '/includes/layout_start.php';
?>

<div class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm dark:border-gray-800 dark:bg-gray-900">
    <!-- شريط الفلاتر والإجراءات -->
    <div class="flex flex-col gap-3 border-b border-gray-100 p-4 sm:flex-row sm:flex-wrap sm:items-center sm:justify-between dark:border-gray-800">
        <div class="flex flex-wrap items-center gap-2">
            <a href="export_excel.php" id="export-excel"
               class="inline-flex items-center gap-2 rounded-xl border border-gray-200 bg-white px-3 py-2 text-sm font-semibold text-gray-700 transition hover:border-brand hover:text-brand dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path stroke-linecap="round" stroke-linejoin="round" d="M7 10l5 5 5-5"/><path stroke-linecap="round" stroke-linejoin="round" d="M12 15V3"/></svg>
                تصدير Excel
            </a>
            <a href="print_view.php" id="export-pdf" target="_blank"
               class="inline-flex items-center gap-2 rounded-xl border border-gray-200 bg-white px-3 py-2 text-sm font-semibold text-gray-700 transition hover:border-brand hover:text-brand dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 9V2h12v7"/><path stroke-linecap="round" stroke-linejoin="round" d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8" rx="1"/></svg>
                تصدير PDF
            </a>
            <?php if (can_manage_status()): ?>
            <button id="btn-add-walkin" type="button"
                    class="inline-flex items-center gap-2 rounded-xl bg-green-600 px-3 py-2 text-sm font-bold text-white transition hover:bg-green-700">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14M5 12h14"/></svg>
                تسجيل حضور مباشر
            </button>
            <?php endif; ?>
        </div>

        <div class="flex flex-1 flex-wrap items-center justify-end gap-2 sm:min-w-[320px]">
            <span id="sync-status" class="w-full text-xs font-medium text-gray-500 sm:w-auto dark:text-gray-400">
                <?php if ($lastSync): ?>
                    آخر مزامنة: <?= htmlspecialchars($lastSync['synced_at'], ENT_QUOTES, 'UTF-8') ?> — <?= (int) $lastSync['rows_synced'] ?> صف
                <?php else: ?>
                    لم تتم أي مزامنة بعد
                <?php endif; ?>
            </span>
            <?php if (is_admin_role()): ?>
            <button id="btn-refresh" type="button"
                    class="inline-flex items-center gap-2 rounded-xl bg-brand px-4 py-2.5 text-sm font-bold text-white transition hover:bg-brand-dark disabled:opacity-60">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M23 4v6h-6"/><path stroke-linecap="round" stroke-linejoin="round" d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"/></svg>
                تحديث البيانات من الشيت
            </button>
            <?php endif; ?>

            <div class="relative" id="filter-dropdown">
                <button id="filter-toggle" type="button"
                        class="inline-flex items-center gap-2 rounded-xl border border-gray-200 bg-white px-4 py-2.5 text-sm font-bold text-gray-700 transition hover:border-brand hover:text-brand dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M7 12h10M10 18h4"/></svg>
                    تصفية
                    <svg class="h-3.5 w-3.5 text-gray-400 transition" id="filter-toggle-arrow" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                </button>
                <div id="filter-panel"
                     class="absolute left-0 z-20 mt-2 hidden w-72 space-y-3 rounded-xl border border-gray-200 bg-white p-3 shadow-lg dark:border-gray-700 dark:bg-gray-800">
                    <div class="relative">
                        <svg class="pointer-events-none absolute right-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><path stroke-linecap="round" d="M21 21l-4.35-4.35"/></svg>
                        <input type="search" id="filter-search" placeholder="ابحث بالاسم أو رقم الهاتف..."
                               class="w-full rounded-xl border border-gray-200 bg-gray-50 py-2.5 pr-10 pl-3 text-sm outline-none transition focus:border-brand focus:ring-2 focus:ring-blue-100 dark:border-gray-700 dark:bg-gray-800 dark:focus:ring-blue-900">
                    </div>
                    <select id="filter-city"
                            class="w-full rounded-xl border border-gray-200 bg-gray-50 px-3 py-2.5 text-sm font-medium outline-none focus:border-brand dark:border-gray-700 dark:bg-gray-800">
                        <option value="">كل المدن</option>
                        <?php foreach (array_keys($cities) as $city): ?>
                            <option value="<?= htmlspecialchars($city, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($city, ENT_QUOTES, 'UTF-8') ?></option>
                        <?php endforeach; ?>
                    </select>
                    <select id="filter-source"
                            class="w-full rounded-xl border border-gray-200 bg-gray-50 px-3 py-2.5 text-sm font-medium outline-none focus:border-brand dark:border-gray-700 dark:bg-gray-800">
                        <option value="">كل المصادر</option>
                        <option value="online">تسجيل إلكتروني</option>
                        <option value="walkin">حضور مباشر</option>
                    </select>
                    <div class="grid grid-cols-2 gap-2">
                        <label class="block text-xs">
                            <span class="mb-1 block font-semibold text-gray-500 dark:text-gray-400">من تاريخ</span>
                            <input type="date" id="filter-date-from"
                                   class="w-full rounded-xl border border-gray-200 bg-gray-50 px-2 py-2 text-xs outline-none focus:border-brand dark:border-gray-700 dark:bg-gray-800">
                        </label>
                        <label class="block text-xs">
                            <span class="mb-1 block font-semibold text-gray-500 dark:text-gray-400">إلى تاريخ</span>
                            <input type="date" id="filter-date-to"
                                   class="w-full rounded-xl border border-gray-200 bg-gray-50 px-2 py-2 text-xs outline-none focus:border-brand dark:border-gray-700 dark:bg-gray-800">
                        </label>
                    </div>
                    <select id="page-size"
                            class="w-full rounded-xl border border-gray-200 bg-gray-50 px-3 py-2.5 text-sm font-medium outline-none focus:border-brand dark:border-gray-700 dark:bg-gray-800">
                        <option value="50" selected>عرض 50</option>
                        <option value="100">عرض 100</option>
                        <option value="150">عرض 150</option>
                        <option value="200">عرض 200</option>
                        <option value="500">عرض 500</option>
                        <option value="0">عرض الكل (<?= $total ?>)</option>
                    </select>
                </div>
            </div>
        </div>
    </div>

    <!-- جدول سطح المكتب -->
    <div class="hidden overflow-x-auto md:block">
        <table class="w-full min-w-[900px] border-collapse text-sm" id="applicants-table" data-filter-table>
            <thead>
                <tr class="border-b border-gray-200 bg-blue-50 text-brand dark:border-gray-700 dark:bg-blue-950/30">
                    <th class="px-4 py-3 text-center font-bold">المدينة</th>
                    <th class="px-4 py-3 text-center font-bold">المصدر</th>
                    <th class="px-4 py-3 text-center font-bold">التاريخ</th>
                    <th class="px-4 py-3 text-center font-bold">الاسم الثلاثي</th>
                    <th class="px-4 py-3 text-center font-bold">رقم الهاتف</th>
                    <th class="px-4 py-3 text-center font-bold">وسيلة النقل</th>
                    <th class="px-4 py-3 text-center font-bold">المناطق المعروفة</th>
                    <th class="px-4 py-3 text-center font-bold">خبرة توصيل سابقة</th>
                    <th class="px-4 py-3 text-center font-bold">هاتف ذكي للعمل</th>
                    <th class="px-4 py-3 text-center font-bold">حالة التواصل</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                <?php foreach ($applicants as $i => $a): ?>
                <?php $sig = answer_signal($a['has_smartphone']); ?>
                <tr class="<?= $i % 2 === 0 ? 'bg-white dark:bg-gray-900' : 'bg-gray-50 dark:bg-gray-900/50' ?> hover:bg-blue-50/50 dark:hover:bg-blue-950/20"
                    data-city="<?= htmlspecialchars($a['city'], ENT_QUOTES, 'UTF-8') ?>"
                    data-source="<?= htmlspecialchars((string) $a['source'], ENT_QUOTES, 'UTF-8') ?>"
                    data-date="<?= htmlspecialchars(applicant_date_key($a['submitted_at']), ENT_QUOTES, 'UTF-8') ?>"
                    data-search="<?= htmlspecialchars(mb_strtolower(trim($a['full_name'] . ' ' . $a['phone'])), ENT_QUOTES, 'UTF-8') ?>">
                    <td class="max-w-[120px] truncate px-4 py-3 text-center"><?= htmlspecialchars($a['city'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td class="px-4 py-3 text-center"><?= source_badge($a['source']) ?></td>
                    <td class="px-4 py-3 text-center whitespace-nowrap"><?= htmlspecialchars(format_date_arabic($a['submitted_at']), ENT_QUOTES, 'UTF-8') ?></td>
                    <td class="max-w-[160px] truncate px-4 py-3 text-center font-medium"><?= htmlspecialchars($a['full_name'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td class="px-4 py-3 text-center whitespace-nowrap" dir="ltr"><?= htmlspecialchars($a['phone'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td class="max-w-[140px] truncate px-4 py-3 text-center" title="<?= htmlspecialchars($a['has_transport'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($a['has_transport'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td class="max-w-[140px] truncate px-4 py-3 text-center" title="<?= htmlspecialchars($a['known_areas'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($a['known_areas'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td class="max-w-[140px] truncate px-4 py-3 text-center" title="<?= htmlspecialchars($a['delivery_experience'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($a['delivery_experience'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td class="px-4 py-3 text-center">
                        <span class="inline-block rounded-full px-3 py-1 text-xs font-bold <?= $sig === 'نعم' ? 'bg-green-100 text-green-700' : ($sig === 'لا' ? 'bg-red-100 text-red-700' : 'bg-gray-100 text-gray-600') ?>"><?= $sig ?></span>
                    </td>
                    <td class="px-4 py-3 text-center">
                        <?php $isContacted = (int) $a['is_contacted']; ?>
                        <span class="inline-block rounded-full px-3 py-1 text-xs font-bold <?= $isContacted ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-600' ?>"><?= $isContacted ? 'تم التواصل' : 'لم يتم التواصل' ?></span>
                        <button type="button"
                                class="js-open-log-modal mt-1 inline-flex items-center gap-1 rounded-lg border border-gray-100 px-2 py-1 text-xs text-gray-400 transition hover:border-brand hover:bg-blue-50 hover:text-brand dark:border-gray-700 dark:hover:border-blue-700 dark:hover:text-blue-300"
                                data-id="<?= (int) $a['id'] ?>"
                                data-name="<?= htmlspecialchars($a['full_name'], ENT_QUOTES, 'UTF-8') ?>"
                                title="سجل النشاط">
                            <svg class="h-3 w-3" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 1 1-2.64-6.36"/><path stroke-linecap="round" stroke-linejoin="round" d="M21 3v4h-4"/></svg>
                            السجل
                        </button>
                        <?php if (can_manage_status()): ?>
                        <button type="button"
                                class="js-open-status-modal mt-1.5 block w-full text-xs font-bold text-brand hover:underline"
                                data-id="<?= (int) $a['id'] ?>"
                                data-name="<?= htmlspecialchars($a['full_name'], ENT_QUOTES, 'UTF-8') ?>"
                                data-contacted="<?= $isContacted ?>"
                                data-wants-work="<?= $a['wants_work'] !== null ? (int) $a['wants_work'] : '' ?>"
                                data-code="<?= htmlspecialchars((string) $a['delegate_code'], ENT_QUOTES, 'UTF-8') ?>">
                            تحديث الحالة
                        </button>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <?php if ($total === 0): ?>
        <p class="px-6 py-12 text-center text-sm text-gray-500 dark:text-gray-400">
            لا توجد بيانات بعد — تأكد أن الشيت مُشارك بصلاحية "أي شخص لديه الرابط: قارئ"، ثم اضغط زر "تحديث البيانات من الشيت".
        </p>
    <?php endif; ?>

    <p id="empty-filter-msg" class="hidden px-6 py-8 text-center text-sm text-gray-500 dark:text-gray-400">
        لا توجد نتائج مطابقة لبحثك أو الفلتر الحالي.
    </p>

    <!-- بطاقات الجوال -->
    <div class="flex flex-col gap-3 p-4 md:hidden" id="applicants-cards">
        <?php foreach ($applicants as $a): ?>
        <?php $sig = answer_signal($a['has_smartphone']); ?>
        <details class="rounded-xl border border-gray-200 bg-white dark:border-gray-700 dark:bg-gray-800" data-filter-card
                 data-city="<?= htmlspecialchars($a['city'], ENT_QUOTES, 'UTF-8') ?>"
                 data-source="<?= htmlspecialchars((string) $a['source'], ENT_QUOTES, 'UTF-8') ?>"
                 data-date="<?= htmlspecialchars(applicant_date_key($a['submitted_at']), ENT_QUOTES, 'UTF-8') ?>"
                 data-search="<?= htmlspecialchars(mb_strtolower(trim($a['full_name'] . ' ' . $a['phone'])), ENT_QUOTES, 'UTF-8') ?>">
            <summary class="flex cursor-pointer list-none items-center justify-between gap-3 px-4 py-3 [&::-webkit-details-marker]:hidden">
                <div class="min-w-0">
                    <p class="truncate font-bold text-gray-900 dark:text-white"><?= htmlspecialchars($a['full_name'], ENT_QUOTES, 'UTF-8') ?></p>
                    <p class="truncate text-xs text-gray-500"><?= htmlspecialchars($a['city'], ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars(format_date_arabic($a['submitted_at']), ENT_QUOTES, 'UTF-8') ?></p>
                    <p class="mt-1"><?= source_badge($a['source']) ?></p>
                </div>
                <span class="text-gray-400">⌄</span>
            </summary>
            <div class="space-y-2 border-t border-gray-100 px-4 py-3 text-sm dark:border-gray-700">
                <div class="flex justify-between gap-3"><span class="text-gray-500">الهاتف</span><span dir="ltr"><?= htmlspecialchars($a['phone'], ENT_QUOTES, 'UTF-8') ?></span></div>
                <div class="flex justify-between gap-3"><span class="text-gray-500">النقل</span><span class="text-left"><?= htmlspecialchars($a['has_transport'], ENT_QUOTES, 'UTF-8') ?></span></div>
                <div class="flex justify-between gap-3"><span class="text-gray-500">المناطق</span><span class="text-left"><?= htmlspecialchars($a['known_areas'], ENT_QUOTES, 'UTF-8') ?></span></div>
                <div class="flex justify-between gap-3"><span class="text-gray-500">الخبرة</span><span class="text-left"><?= htmlspecialchars($a['delivery_experience'], ENT_QUOTES, 'UTF-8') ?></span></div>
                <div class="flex justify-between gap-3"><span class="text-gray-500">هاتف ذكي</span>
                    <span class="rounded-full px-2 py-0.5 text-xs font-bold <?= $sig === 'نعم' ? 'bg-green-100 text-green-700' : ($sig === 'لا' ? 'bg-red-100 text-red-700' : 'bg-gray-100 text-gray-600') ?>"><?= $sig ?></span>
                </div>
                <?php $isContacted = (int) $a['is_contacted']; ?>
                <div class="flex items-center justify-between gap-3 border-t border-gray-100 pt-2 dark:border-gray-700">
                    <span class="text-gray-500">حالة التواصل</span>
                    <span class="rounded-full px-2 py-0.5 text-xs font-bold <?= $isContacted ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-600' ?>"><?= $isContacted ? 'تم التواصل' : 'لم يتم التواصل' ?></span>
                </div>
                <button type="button"
                        class="js-open-log-modal mt-1 inline-flex w-full items-center justify-center gap-1.5 rounded-xl border border-gray-100 px-3 py-2 text-xs text-gray-400 transition hover:border-brand hover:bg-blue-50 hover:text-brand dark:border-gray-700 dark:hover:text-blue-300"
                        data-id="<?= (int) $a['id'] ?>"
                        data-name="<?= htmlspecialchars($a['full_name'], ENT_QUOTES, 'UTF-8') ?>">
                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 1 1-2.64-6.36"/><path stroke-linecap="round" stroke-linejoin="round" d="M21 3v4h-4"/></svg>
                    السجل
                </button>
                <?php if (can_manage_status()): ?>
                <button type="button"
                        class="js-open-status-modal w-full rounded-xl border border-gray-200 px-3 py-2 text-xs font-bold text-brand transition hover:border-brand dark:border-gray-700"
                        data-id="<?= (int) $a['id'] ?>"
                        data-name="<?= htmlspecialchars($a['full_name'], ENT_QUOTES, 'UTF-8') ?>"
                        data-contacted="<?= $isContacted ?>"
                        data-wants-work="<?= $a['wants_work'] !== null ? (int) $a['wants_work'] : '' ?>"
                        data-code="<?= htmlspecialchars((string) $a['delegate_code'], ENT_QUOTES, 'UTF-8') ?>">
                    تحديث حالة التواصل
                </button>
                <?php endif; ?>
            </div>
        </details>
        <?php endforeach; ?>
        <p id="empty-filter-msg-cards" class="hidden py-6 text-center text-sm text-gray-500">لا توجد نتائج مطابقة.</p>
    </div>

    <!-- ترقيم الصفحات -->
    <?php if ($total > 0): ?>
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
    <?php endif; ?>
</div>

<p class="mt-4 text-center text-xs leading-relaxed text-gray-500 dark:text-gray-400">
    * المؤشرات الخاصة بـ "وسيلة النقل" و"خبرة التوصيل" تقديرية ومبنية على نص الإجابة الحرة في الاستبيان.
</p>

<?php if (can_manage_status()): ?>
<!-- نافذة تحديث حالة التواصل -->
<div id="status-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/40 p-4">
    <div class="w-full max-w-md rounded-2xl border border-gray-200 bg-white p-5 shadow-xl dark:border-gray-700 dark:bg-gray-900">
        <div class="mb-1 flex items-center justify-between">
            <h3 class="text-base font-extrabold text-gray-900 dark:text-white">تحديث حالة التواصل</h3>
            <button type="button" id="status-modal-close" class="rounded-lg p-1 text-gray-400 transition hover:text-gray-600 dark:hover:text-gray-200">✕</button>
        </div>
        <p class="mb-4 text-sm text-gray-500 dark:text-gray-400">المتقدم: <span id="status-modal-name" class="font-bold text-gray-800 dark:text-gray-200"></span></p>
        <form id="status-form" class="space-y-4">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($token, ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="id" id="status-modal-id" value="">
            <div>
                <label class="mb-1.5 block text-sm font-semibold text-gray-600 dark:text-gray-300">هل تم التواصل؟</label>
                <select name="is_contacted" id="status-is-contacted"
                        class="w-full rounded-xl border border-gray-200 bg-gray-50 px-4 py-2.5 text-sm font-medium outline-none focus:border-brand dark:border-gray-700 dark:bg-gray-800">
                    <option value="0">لا</option>
                    <option value="1">نعم</option>
                </select>
            </div>
            <div id="status-wants-work-wrap" class="hidden">
                <label class="mb-1.5 block text-sm font-semibold text-gray-600 dark:text-gray-300">هل يريد العمل؟ <span class="text-red-500">*</span></label>
                <select name="wants_work" id="status-wants-work"
                        class="w-full rounded-xl border border-gray-200 bg-gray-50 px-4 py-2.5 text-sm font-medium outline-none focus:border-brand dark:border-gray-700 dark:bg-gray-800">
                    <option value="">— اختر —</option>
                    <option value="1">نعم، يريد العمل</option>
                    <option value="0">لا، لا يريد العمل</option>
                </select>
                <p class="mt-1.5 text-xs text-gray-400 dark:text-gray-500">عند اختيار "نعم" يُنقل المتقدم إلى قائمة "يريدون العمل" لمباشرة العمل لاحقاً.</p>
            </div>
            <p id="status-form-msg" class="hidden text-sm font-bold"></p>
            <div class="flex items-center justify-end gap-2 pt-1">
                <button type="button" id="status-modal-cancel"
                        class="rounded-xl border border-gray-200 px-4 py-2.5 text-sm font-bold text-gray-600 transition hover:border-brand hover:text-brand dark:border-gray-700 dark:text-gray-300">
                    إلغاء
                </button>
                <button type="submit" id="status-modal-submit"
                        class="rounded-xl bg-brand px-5 py-2.5 text-sm font-bold text-white transition hover:bg-brand-dark disabled:opacity-60">
                    حفظ
                </button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<?php if (can_manage_status()): ?>
<?php
$walkinForcedCity = admin_city_filter();
$walkinCities     = array_keys(SHEET_TABS);
?>
<!-- نافذة تسجيل "حضور مباشر" (Walk-in) -->
<div id="walkin-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/40 p-4">
    <div class="w-full max-w-lg rounded-2xl border border-gray-200 bg-white p-5 shadow-xl dark:border-gray-700 dark:bg-gray-900" style="max-height:90vh;overflow-y:auto">
        <div class="mb-1 flex items-center justify-between">
            <h3 class="text-base font-extrabold text-gray-900 dark:text-white">تسجيل مندوب حضور مباشر</h3>
            <button type="button" id="walkin-modal-close" class="rounded-lg p-1 text-gray-400 transition hover:text-gray-600 dark:hover:text-gray-200">✕</button>
        </div>
        <p class="mb-4 text-sm text-gray-500 dark:text-gray-400">يُسجَّل المتقدم كـ "حضور مباشر" وينتقل إلى قائمة "يريدون العمل"، أو إلى "المناديب النشطة" مباشرةً عند إدخال كود المندوب.</p>
        <form id="walkin-form" class="space-y-4">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($token, ENT_QUOTES, 'UTF-8') ?>">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label class="mb-1.5 block text-sm font-semibold text-gray-600 dark:text-gray-300">الاسم الثلاثي <span class="text-red-500">*</span></label>
                    <input type="text" name="full_name" id="walkin-name" maxlength="255" required
                           class="w-full rounded-xl border border-gray-200 bg-gray-50 px-4 py-2.5 text-sm outline-none focus:border-brand focus:ring-2 focus:ring-blue-100 dark:border-gray-700 dark:bg-gray-800 dark:focus:ring-blue-900">
                </div>
                <div>
                    <label class="mb-1.5 block text-sm font-semibold text-gray-600 dark:text-gray-300">رقم الهاتف <span class="text-red-500">*</span></label>
                    <input type="text" name="phone" id="walkin-phone" maxlength="50" required dir="ltr"
                           class="w-full rounded-xl border border-gray-200 bg-gray-50 px-4 py-2.5 text-sm outline-none focus:border-brand focus:ring-2 focus:ring-blue-100 dark:border-gray-700 dark:bg-gray-800 dark:focus:ring-blue-900">
                </div>
                <div>
                    <label class="mb-1.5 block text-sm font-semibold text-gray-600 dark:text-gray-300">المدينة <span class="text-red-500">*</span></label>
                    <?php if ($walkinForcedCity !== null): ?>
                        <input type="hidden" name="city" value="<?= htmlspecialchars($walkinForcedCity, ENT_QUOTES, 'UTF-8') ?>">
                        <input type="text" value="<?= htmlspecialchars($walkinForcedCity, ENT_QUOTES, 'UTF-8') ?>" disabled
                               class="w-full rounded-xl border border-gray-200 bg-gray-100 px-4 py-2.5 text-sm text-gray-500 dark:border-gray-700 dark:bg-gray-800">
                    <?php else: ?>
                        <select name="city" id="walkin-city"
                                class="w-full rounded-xl border border-gray-200 bg-gray-50 px-4 py-2.5 text-sm font-medium outline-none focus:border-brand dark:border-gray-700 dark:bg-gray-800">
                            <?php foreach ($walkinCities as $c): ?>
                                <option value="<?= htmlspecialchars($c, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($c, ENT_QUOTES, 'UTF-8') ?></option>
                            <?php endforeach; ?>
                        </select>
                    <?php endif; ?>
                </div>
                <div>
                    <label class="mb-1.5 block text-sm font-semibold text-gray-600 dark:text-gray-300">هاتف ذكي للعمل</label>
                    <select name="has_smartphone" id="walkin-smartphone"
                            class="w-full rounded-xl border border-gray-200 bg-gray-50 px-4 py-2.5 text-sm font-medium outline-none focus:border-brand dark:border-gray-700 dark:bg-gray-800">
                        <option value="نعم">نعم</option>
                        <option value="لا">لا</option>
                    </select>
                </div>
                <div class="sm:col-span-2">
                    <label class="mb-1.5 block text-sm font-semibold text-gray-600 dark:text-gray-300">وسيلة النقل</label>
                    <input type="text" name="has_transport" id="walkin-transport" maxlength="255" placeholder="مثال: سيارة 2015، دراجة نارية..."
                           class="w-full rounded-xl border border-gray-200 bg-gray-50 px-4 py-2.5 text-sm outline-none focus:border-brand focus:ring-2 focus:ring-blue-100 dark:border-gray-700 dark:bg-gray-800 dark:focus:ring-blue-900">
                </div>
                <div class="sm:col-span-2">
                    <label class="mb-1.5 block text-sm font-semibold text-gray-600 dark:text-gray-300">المناطق المعروفة</label>
                    <input type="text" name="known_areas" id="walkin-areas" maxlength="500" placeholder="مثال: وسط البلد، حي الأندلس..."
                           class="w-full rounded-xl border border-gray-200 bg-gray-50 px-4 py-2.5 text-sm outline-none focus:border-brand focus:ring-2 focus:ring-blue-100 dark:border-gray-700 dark:bg-gray-800 dark:focus:ring-blue-900">
                </div>
                <div class="sm:col-span-2">
                    <label class="mb-1.5 block text-sm font-semibold text-gray-600 dark:text-gray-300">خبرة توصيل سابقة</label>
                    <input type="text" name="delivery_experience" id="walkin-experience" maxlength="500" placeholder="مثال: نعم، شركة درب السبيل..."
                           class="w-full rounded-xl border border-gray-200 bg-gray-50 px-4 py-2.5 text-sm outline-none focus:border-brand focus:ring-2 focus:ring-blue-100 dark:border-gray-700 dark:bg-gray-800 dark:focus:ring-blue-900">
                </div>
                <div class="sm:col-span-2">
                    <label class="mb-1.5 block text-sm font-semibold text-gray-600 dark:text-gray-300">كود المندوب <span class="text-gray-400">(اختياري)</span></label>
                    <input type="text" name="delegate_code" id="walkin-code" maxlength="50" placeholder="اتركه فارغاً لنقله إلى قائمة (يريدون العمل)" autocomplete="off"
                           class="w-full rounded-xl border border-gray-200 bg-gray-50 px-4 py-2.5 text-sm outline-none focus:border-brand focus:ring-2 focus:ring-blue-100 dark:border-gray-700 dark:bg-gray-800 dark:focus:ring-blue-900">
                </div>
            </div>
            <p id="walkin-form-msg" class="hidden text-sm font-bold"></p>
            <div class="flex items-center justify-end gap-2 pt-1">
                <button type="button" id="walkin-modal-cancel"
                        class="rounded-xl border border-gray-200 px-4 py-2.5 text-sm font-bold text-gray-600 transition hover:border-brand hover:text-brand dark:border-gray-700 dark:text-gray-300">
                    إلغاء
                </button>
                <button type="submit" id="walkin-modal-submit"
                        class="rounded-xl bg-green-600 px-5 py-2.5 text-sm font-bold text-white transition hover:bg-green-700 disabled:opacity-60">
                    حفظ وتسجيل
                </button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<?php require __DIR__ . '/includes/layout_end.php'; ?>
