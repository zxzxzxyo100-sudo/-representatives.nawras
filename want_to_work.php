<?php
require_once __DIR__ . '/includes/auth.php';
require_login();
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/helpers.php';

$pdo   = get_db();
$token = csrf_token();

$cityFilter = admin_city_filter();
$cityAnd    = $cityFilter !== null ? " AND city = :city" : "";

// المتقدمون الذين أفادوا برغبتهم في العمل ولم يُسنَد لهم كود مندوب بعد
$stmt = $pdo->prepare(
    "SELECT id, city, source, submitted_at, full_name, phone, has_transport, known_areas, delivery_experience, called_at
       FROM applicants
      WHERE wants_work = 1 AND (delegate_code IS NULL OR delegate_code = ''){$cityAnd}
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

$activePage   = 'want_to_work';
$docTitle     = 'يريدون العمل — captain';
$breadcrumbs  = [
    ['label' => 'الصفحة الرئيسية', 'url' => 'index.php'],
    ['label' => 'المتقدمون', 'url' => 'applicants.php'],
    ['label' => 'يريدون العمل', 'url' => null],
];
$pageTitle    = 'المتقدمون الراغبون في العمل';
$pageSubtitle = 'تم التواصل معهم وأبدوا رغبتهم في العمل — بانتظار مباشرة العمل بكود مندوب';

require __DIR__ . '/includes/layout_start.php';
?>

<div class="overflow-hidden rounded-2xl border border-green-200 bg-white shadow-sm dark:border-green-900/40 dark:bg-gray-900">
    <div class="flex items-center justify-between gap-3 border-b border-green-100 bg-green-50 p-4 dark:border-green-900/30 dark:bg-green-950/20">
        <h2 class="text-base font-extrabold text-green-700 dark:text-green-400">يريدون العمل (<?= $total ?>)</h2>
        <p class="text-xs text-green-600 dark:text-green-400">اضغط "مباشرة العمل" لإدخال كود المندوب ونقله إلى المناديب</p>
    </div>

    <?php require __DIR__ . '/includes/filter_bar.php'; ?>

    <!-- جدول سطح المكتب -->
    <div class="hidden overflow-x-auto md:block">
        <table class="w-full min-w-[900px] border-collapse text-sm" data-filter-table>
            <thead>
                <tr class="border-b border-green-100 bg-green-50/50 text-green-700 dark:border-green-900/30 dark:bg-green-950/10 dark:text-green-400">
                    <th class="px-4 py-3 text-center font-bold">#</th>
                    <th class="px-4 py-3 text-center font-bold">المدينة</th>
                    <th class="px-4 py-3 text-center font-bold">المصدر</th>
                    <th class="px-4 py-3 text-center font-bold">الاسم الثلاثي</th>
                    <th class="px-4 py-3 text-center font-bold">رقم الهاتف</th>
                    <th class="px-4 py-3 text-center font-bold">وسيلة النقل</th>
                    <th class="px-4 py-3 text-center font-bold">المناطق المعروفة</th>
                    <th class="px-4 py-3 text-center font-bold">تاريخ التواصل</th>
                    <th class="px-4 py-3 text-center font-bold">إجراءات</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                <?php foreach ($list as $i => $r): ?>
                <tr class="<?= $i % 2 === 0 ? 'bg-white dark:bg-gray-900' : 'bg-green-50/20 dark:bg-green-950/10' ?> hover:bg-green-50/40"
                    data-city="<?= htmlspecialchars($r['city'], ENT_QUOTES, 'UTF-8') ?>"
                    data-source="<?= htmlspecialchars((string) $r['source'], ENT_QUOTES, 'UTF-8') ?>"
                    data-date="<?= htmlspecialchars(applicant_date_key($r['submitted_at']), ENT_QUOTES, 'UTF-8') ?>"
                    data-search="<?= htmlspecialchars(mb_strtolower(trim($r['full_name'] . ' ' . $r['phone'])), ENT_QUOTES, 'UTF-8') ?>">
                    <td class="px-4 py-3 text-center text-gray-400"><?= $i + 1 ?></td>
                    <td class="max-w-[120px] truncate px-4 py-3 text-center"><?= htmlspecialchars($r['city'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td class="px-4 py-3 text-center"><?= source_badge($r['source']) ?></td>
                    <td class="max-w-[180px] truncate px-4 py-3 text-center font-medium"><?= htmlspecialchars($r['full_name'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td class="px-4 py-3 text-center whitespace-nowrap" dir="ltr"><?= htmlspecialchars($r['phone'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td class="max-w-[140px] truncate px-4 py-3 text-center" title="<?= htmlspecialchars($r['has_transport'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($r['has_transport'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td class="max-w-[140px] truncate px-4 py-3 text-center" title="<?= htmlspecialchars($r['known_areas'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($r['known_areas'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td class="px-4 py-3 text-center whitespace-nowrap"><?= htmlspecialchars(format_date_arabic($r['called_at']), ENT_QUOTES, 'UTF-8') ?></td>
                    <td class="px-4 py-3 text-center">
                        <div class="flex flex-col items-stretch gap-1.5">
                            <button type="button"
                                    class="js-open-log-modal inline-flex items-center justify-center gap-1.5 rounded-lg border border-gray-200 px-2.5 py-1.5 text-xs font-semibold text-gray-500 transition hover:border-brand hover:bg-blue-50 hover:text-brand dark:border-gray-700 dark:text-gray-400 dark:hover:border-blue-700 dark:hover:bg-blue-950/30 dark:hover:text-blue-300"
                                    data-id="<?= (int) $r['id'] ?>"
                                    data-name="<?= htmlspecialchars($r['full_name'], ENT_QUOTES, 'UTF-8') ?>"
                                    title="سجل النشاط">
                                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 1 1-2.64-6.36"/><path stroke-linecap="round" stroke-linejoin="round" d="M21 3v4h-4"/></svg>
                                السجل
                            </button>
                            <?php if (can_manage_status()): ?>
                            <button type="button"
                                    class="js-open-start-modal rounded-lg bg-green-600 px-3 py-1.5 text-xs font-bold text-white transition hover:bg-green-700"
                                    data-id="<?= (int) $r['id'] ?>"
                                    data-name="<?= htmlspecialchars($r['full_name'], ENT_QUOTES, 'UTF-8') ?>">
                                مباشرة العمل
                            </button>
                            <?php endif; ?>
                        </div>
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
        <div class="rounded-xl border border-green-100 bg-white px-4 py-3 dark:border-green-900/30 dark:bg-gray-800" data-filter-card
             data-city="<?= htmlspecialchars($r['city'], ENT_QUOTES, 'UTF-8') ?>"
             data-source="<?= htmlspecialchars((string) $r['source'], ENT_QUOTES, 'UTF-8') ?>"
             data-date="<?= htmlspecialchars(applicant_date_key($r['submitted_at']), ENT_QUOTES, 'UTF-8') ?>"
             data-search="<?= htmlspecialchars(mb_strtolower(trim($r['full_name'] . ' ' . $r['phone'])), ENT_QUOTES, 'UTF-8') ?>">
            <p class="font-bold text-gray-900 dark:text-white"><?= htmlspecialchars($r['full_name'], ENT_QUOTES, 'UTF-8') ?></p>
            <p class="mt-0.5 text-xs text-gray-500"><?= htmlspecialchars($r['city'], ENT_QUOTES, 'UTF-8') ?> · <span dir="ltr"><?= htmlspecialchars($r['phone'], ENT_QUOTES, 'UTF-8') ?></span></p>
            <p class="mt-1"><?= source_badge($r['source']) ?></p>
            <p class="mt-1 text-xs text-gray-400">تاريخ التواصل: <?= htmlspecialchars(format_date_arabic($r['called_at']), ENT_QUOTES, 'UTF-8') ?></p>
            <div class="mt-2 flex gap-2">
                <button type="button"
                        class="js-open-log-modal inline-flex flex-1 items-center justify-center gap-1.5 rounded-xl border border-gray-200 px-3 py-2 text-xs font-semibold text-gray-500 transition hover:border-brand hover:text-brand dark:border-gray-700"
                        data-id="<?= (int) $r['id'] ?>"
                        data-name="<?= htmlspecialchars($r['full_name'], ENT_QUOTES, 'UTF-8') ?>">السجل</button>
                <?php if (can_manage_status()): ?>
                <button type="button"
                        class="js-open-start-modal flex-1 rounded-xl bg-green-600 px-3 py-2 text-xs font-bold text-white transition hover:bg-green-700"
                        data-id="<?= (int) $r['id'] ?>"
                        data-name="<?= htmlspecialchars($r['full_name'], ENT_QUOTES, 'UTF-8') ?>">مباشرة العمل</button>
                <?php endif; ?>
            </div>
        </div>
        <?php endforeach; ?>
        <?php if ($total === 0): ?>
            <p class="py-6 text-center text-sm text-gray-500">لا يوجد متقدمون في هذه القائمة بعد.</p>
        <?php endif; ?>
        <p id="empty-filter-msg-cards" class="hidden py-6 text-center text-sm text-gray-500">لا توجد نتائج مطابقة.</p>
    </div>

    <?php require __DIR__ . '/includes/pagination_bar.php'; ?>
</div>

<?php if (can_manage_status()): ?>
<!-- نافذة "مباشرة العمل" — إدخال كود المندوب الإجباري -->
<div id="start-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/40 p-4">
    <div class="w-full max-w-md rounded-2xl border border-gray-200 bg-white p-5 shadow-xl dark:border-gray-700 dark:bg-gray-900">
        <div class="mb-1 flex items-center justify-between">
            <h3 class="text-base font-extrabold text-gray-900 dark:text-white">مباشرة العمل</h3>
            <button type="button" id="start-modal-close" class="rounded-lg p-1 text-gray-400 transition hover:text-gray-600 dark:hover:text-gray-200">✕</button>
        </div>
        <p class="mb-4 text-sm text-gray-500 dark:text-gray-400">المتقدم: <span id="start-modal-name" class="font-bold text-gray-800 dark:text-gray-200"></span></p>
        <form id="start-form" class="space-y-4">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($token, ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="id" id="start-modal-id" value="">
            <input type="hidden" name="is_contacted" value="1">
            <input type="hidden" name="start_working" value="1">
            <div>
                <label class="mb-1.5 block text-sm font-semibold text-gray-600 dark:text-gray-300">كود المندوب <span class="text-red-500">*</span></label>
                <input type="text" name="delegate_code" id="start-delegate-code" maxlength="50" placeholder="أدخل كود المندوب" autocomplete="off"
                       class="w-full rounded-xl border border-gray-200 bg-gray-50 px-4 py-2.5 text-sm outline-none focus:border-brand focus:ring-2 focus:ring-blue-100 dark:border-gray-700 dark:bg-gray-800 dark:focus:ring-blue-900">
                <p class="mt-1.5 text-xs text-gray-400 dark:text-gray-500">بعد الحفظ يُنقل المتقدم تلقائياً إلى قائمة "المناديب النشطة".</p>
            </div>
            <p id="start-form-msg" class="hidden text-sm font-bold"></p>
            <div class="flex items-center justify-end gap-2 pt-1">
                <button type="button" id="start-modal-cancel"
                        class="rounded-xl border border-gray-200 px-4 py-2.5 text-sm font-bold text-gray-600 transition hover:border-brand hover:text-brand dark:border-gray-700 dark:text-gray-300">
                    إلغاء
                </button>
                <button type="submit" id="start-modal-submit"
                        class="rounded-xl bg-green-600 px-5 py-2.5 text-sm font-bold text-white transition hover:bg-green-700 disabled:opacity-60">
                    مباشرة العمل
                </button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<?php require __DIR__ . '/includes/layout_end.php'; ?>
