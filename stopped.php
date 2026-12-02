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
    "SELECT id, city, full_name, phone, delegate_code, called_at, started_working_at, stopped_working_at, stop_reason
     FROM applicants
     WHERE delegate_code IS NOT NULL AND delegate_code != '' AND stopped_working_at IS NOT NULL{$cityAnd}
     ORDER BY stopped_working_at DESC, id DESC"
);
$cityFilter !== null ? $stmt->execute([':city' => $cityFilter]) : $stmt->execute();
$list = $stmt->fetchAll();

$total = count($list);

$activePage   = 'stopped';
$docTitle     = 'المتوقفون عن العمل — captain';
$breadcrumbs  = [
    ['label' => 'الصفحة الرئيسية', 'url' => 'index.php'],
    ['label' => 'المناديب', 'url' => 'representatives.php'],
    ['label' => 'المتوقفون عن العمل', 'url' => null],
];
$pageTitle    = 'المتوقفون عن العمل';
$pageSubtitle = 'المناديب الذين تم إيقافهم عن العمل';

require __DIR__ . '/includes/layout_start.php';
?>

<div class="overflow-hidden rounded-2xl border border-orange-200 bg-white shadow-sm dark:border-orange-900/40 dark:bg-gray-900">
    <div class="flex items-center justify-between gap-3 border-b border-orange-100 bg-orange-50 p-4 dark:border-orange-900/30 dark:bg-orange-950/20">
        <h2 class="text-base font-extrabold text-orange-700 dark:text-orange-400">المتوقفون عن العمل (<?= $total ?>)</h2>
        <p class="text-xs text-orange-500 dark:text-orange-400">مناديب تم إيقافهم — يمكن إعادة تفعيلهم من هنا</p>
    </div>

    <!-- جدول سطح المكتب -->
    <div class="hidden overflow-x-auto md:block">
        <table class="w-full min-w-[860px] border-collapse text-sm">
            <thead>
                <tr class="border-b border-orange-100 bg-orange-50/50 text-orange-700 dark:border-orange-900/30 dark:bg-orange-950/10 dark:text-orange-400">
                    <th class="px-4 py-3 text-center font-bold">المدينة</th>
                    <th class="px-4 py-3 text-center font-bold">الاسم الثلاثي</th>
                    <th class="px-4 py-3 text-center font-bold">رقم الهاتف</th>
                    <th class="px-4 py-3 text-center font-bold">كود المندوب</th>
                    <th class="px-4 py-3 text-center font-bold">تاريخ البدء</th>
                    <th class="px-4 py-3 text-center font-bold">تاريخ الإيقاف</th>
                    <th class="px-4 py-3 text-center font-bold">سبب الإيقاف</th>
                    <?php if (can_manage_status()): ?>
                    <th class="px-4 py-3 text-center font-bold">إجراءات</th>
                    <?php endif; ?>
                    <th class="px-4 py-3 text-center font-bold">السجل</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                <?php foreach ($list as $i => $d): ?>
                <tr class="<?= $i % 2 === 0 ? 'bg-white dark:bg-gray-900' : 'bg-orange-50/20 dark:bg-orange-950/10' ?> hover:bg-orange-50/40">
                    <td class="px-4 py-3 text-center"><?= htmlspecialchars($d['city'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td class="px-4 py-3 text-center font-medium"><?= htmlspecialchars($d['full_name'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td class="px-4 py-3 text-center whitespace-nowrap" dir="ltr"><?= htmlspecialchars($d['phone'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td class="px-4 py-3 text-center">
                        <span class="inline-block rounded-full bg-brand/10 px-3 py-1 text-xs font-bold text-brand dark:bg-brand-light/10 dark:text-brand-light"><?= htmlspecialchars($d['delegate_code'], ENT_QUOTES, 'UTF-8') ?></span>
                    </td>
                    <td class="px-4 py-3 text-center whitespace-nowrap"><?= htmlspecialchars(format_date_arabic($d['started_working_at']), ENT_QUOTES, 'UTF-8') ?></td>
                    <td class="px-4 py-3 text-center whitespace-nowrap">
                        <span class="inline-block rounded-full bg-orange-100 px-2 py-0.5 text-xs font-bold text-orange-700 dark:bg-orange-950/30 dark:text-orange-400"><?= htmlspecialchars(format_date_arabic($d['stopped_working_at']), ENT_QUOTES, 'UTF-8') ?></span>
                    </td>
                    <td class="max-w-[200px] px-4 py-3 text-center text-gray-600 dark:text-gray-400"><?= htmlspecialchars($d['stop_reason'] ?? '—', ENT_QUOTES, 'UTF-8') ?></td>
                    <?php if (can_manage_status()): ?>
                    <td class="px-4 py-3 text-center">
                        <button type="button"
                                class="js-toggle-delegate-status rounded-lg border border-green-200 px-3 py-1.5 text-xs font-bold text-green-700 transition hover:bg-green-50 dark:border-green-900/50 dark:text-green-400 dark:hover:bg-green-950/30"
                                data-id="<?= (int) $d['id'] ?>"
                                data-action="resume"
                                data-token="<?= htmlspecialchars($token, ENT_QUOTES, 'UTF-8') ?>"
                                data-confirm="هل تريد إعادة تفعيل هذا المندوب؟">
                            إعادة التفعيل
                        </button>
                    </td>
                    <?php endif; ?>
                    <td class="px-4 py-3 text-center">
                        <button type="button"
                                class="js-open-log-modal inline-flex items-center gap-1 rounded-lg border border-gray-200 px-2 py-1 text-xs text-gray-500 transition hover:border-brand hover:bg-blue-50 hover:text-brand dark:border-gray-700 dark:hover:text-blue-300"
                                data-id="<?= (int) $d['id'] ?>"
                                data-name="<?= htmlspecialchars($d['full_name'], ENT_QUOTES, 'UTF-8') ?>"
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
            لا يوجد مناديب متوقفون حالياً.
        </p>
    <?php endif; ?>

    <!-- بطاقات الجوال -->
    <div class="flex flex-col gap-3 p-4 md:hidden">
        <?php foreach ($list as $d): ?>
        <div class="rounded-xl border border-orange-100 bg-white dark:border-orange-900/30 dark:bg-gray-800">
            <div class="flex items-center justify-between gap-3 px-4 py-3">
                <div class="min-w-0">
                    <p class="truncate font-bold text-gray-900 dark:text-white"><?= htmlspecialchars($d['full_name'], ENT_QUOTES, 'UTF-8') ?></p>
                    <p class="truncate text-xs text-gray-500"><?= htmlspecialchars($d['city'], ENT_QUOTES, 'UTF-8') ?> · <span dir="ltr"><?= htmlspecialchars($d['phone'], ENT_QUOTES, 'UTF-8') ?></span></p>
                </div>
                <span class="shrink-0 rounded-full bg-brand/10 px-3 py-1 text-xs font-bold text-brand"><?= htmlspecialchars($d['delegate_code'], ENT_QUOTES, 'UTF-8') ?></span>
            </div>
            <div class="space-y-2 border-t border-gray-100 px-4 py-3 text-sm dark:border-gray-700">
                <div class="flex justify-between gap-3"><span class="text-gray-500">تاريخ الإيقاف</span><span><?= htmlspecialchars(format_date_arabic($d['stopped_working_at']), ENT_QUOTES, 'UTF-8') ?></span></div>
                <div class="flex justify-between gap-3"><span class="text-gray-500">سبب الإيقاف</span><span class="text-right text-gray-700 dark:text-gray-300"><?= htmlspecialchars($d['stop_reason'] ?? '—', ENT_QUOTES, 'UTF-8') ?></span></div>
                <?php if (can_manage_status()): ?>
                <button type="button"
                        class="js-toggle-delegate-status mt-1 w-full rounded-xl border border-green-200 px-3 py-2 text-xs font-bold text-green-700 transition hover:bg-green-50 dark:border-green-900/50 dark:text-green-400"
                        data-id="<?= (int) $d['id'] ?>"
                        data-action="resume"
                        data-token="<?= htmlspecialchars($token, ENT_QUOTES, 'UTF-8') ?>"
                        data-confirm="هل تريد إعادة تفعيل هذا المندوب؟">
                    إعادة التفعيل
                </button>
                <?php endif; ?>
            </div>
        </div>
        <?php endforeach; ?>
        <?php if ($total === 0): ?>
            <p class="py-6 text-center text-sm text-gray-500">لا يوجد مناديب متوقفون حالياً.</p>
        <?php endif; ?>
    </div>
</div>

<?php require __DIR__ . '/includes/layout_end.php'; ?>
