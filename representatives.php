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
    "SELECT id, city, source, full_name, phone, delegate_code, is_contacted, called_at, started_working_at, stopped_working_at, stop_reason
       FROM applicants
      WHERE delegate_code IS NOT NULL AND delegate_code != '' AND (stopped_working_at IS NULL){$cityAnd}
   ORDER BY started_working_at DESC, id DESC"
);
$cityFilter !== null ? $stmt->execute([':city' => $cityFilter]) : $stmt->execute();
$delegates = $stmt->fetchAll();

$total = count($delegates);

$activePage  = 'representatives';
$docTitle    = 'المناديب — captain';
$breadcrumbs = [
    ['label' => 'الصفحة الرئيسية', 'url' => 'index.php'],
    ['label' => 'المندوبون', 'url' => null],
];
$pageTitle    = 'المناديب النشطة';
$pageSubtitle = 'المتقدمون الذين تم التواصل معهم وبدأوا العمل بكود مندوب';

require __DIR__ . '/includes/layout_start.php';
?>

<div class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm dark:border-gray-800 dark:bg-gray-900">
    <div class="flex items-center justify-between gap-3 border-b border-gray-100 p-4 dark:border-gray-800">
        <h2 class="text-base font-extrabold text-gray-900 dark:text-white">المناديب النشطة (<?= $total ?>)</h2>
        <p class="text-xs text-gray-500 dark:text-gray-400">يُنقل المتقدم إلى هذه القائمة تلقائياً عند إدخال "كود المندوب" من صفحة المتقدمين</p>
    </div>

    <!-- جدول سطح المكتب -->
    <div class="hidden overflow-x-auto md:block">
        <table class="w-full min-w-[860px] border-collapse text-sm">
            <thead>
                <tr class="border-b border-gray-200 bg-blue-50 text-brand dark:border-gray-700 dark:bg-blue-950/30">
                    <th class="px-4 py-3 text-center font-bold">المدينة</th>
                    <th class="px-4 py-3 text-center font-bold">المصدر</th>
                    <th class="px-4 py-3 text-center font-bold">الاسم الثلاثي</th>
                    <th class="px-4 py-3 text-center font-bold">رقم الهاتف</th>
                    <th class="px-4 py-3 text-center font-bold">كود المندوب</th>
                    <th class="px-4 py-3 text-center font-bold">تاريخ التواصل</th>
                    <th class="px-4 py-3 text-center font-bold">تاريخ بدء العمل</th>
                    <th class="px-4 py-3 text-center font-bold">حالة العمل</th>
                    <?php if (can_manage_status()): ?>
                    <th class="px-4 py-3 text-center font-bold">إجراءات</th>
                    <?php endif; ?>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                <?php foreach ($delegates as $i => $d): ?>
                <tr class="<?= $i % 2 === 0 ? 'bg-white dark:bg-gray-900' : 'bg-gray-50 dark:bg-gray-900/50' ?> hover:bg-blue-50/50 dark:hover:bg-blue-950/20">
                    <td class="max-w-[120px] truncate px-4 py-3 text-center"><?= htmlspecialchars($d['city'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td class="px-4 py-3 text-center"><?= source_badge($d['source']) ?></td>
                    <td class="max-w-[180px] truncate px-4 py-3 text-center font-medium"><?= htmlspecialchars($d['full_name'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td class="px-4 py-3 text-center whitespace-nowrap" dir="ltr"><?= htmlspecialchars($d['phone'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td class="px-4 py-3 text-center">
                        <span class="inline-block rounded-full bg-brand/10 px-3 py-1 text-xs font-bold text-brand dark:bg-brand-light/10 dark:text-brand-light"><?= htmlspecialchars($d['delegate_code'], ENT_QUOTES, 'UTF-8') ?></span>
                    </td>
                    <td class="px-4 py-3 text-center whitespace-nowrap"><?= htmlspecialchars(format_date_arabic($d['called_at']), ENT_QUOTES, 'UTF-8') ?></td>
                    <td class="px-4 py-3 text-center whitespace-nowrap"><?= htmlspecialchars(format_date_arabic($d['started_working_at']), ENT_QUOTES, 'UTF-8') ?></td>
                    <td class="px-4 py-3 text-center whitespace-nowrap">
                        <?php if ($d['stopped_working_at'] !== null): ?>
                            <span class="inline-block rounded-full bg-red-100 px-3 py-1 text-xs font-bold text-red-700 dark:bg-red-950/30 dark:text-red-400">متوقف منذ <?= htmlspecialchars(format_date_arabic($d['stopped_working_at']), ENT_QUOTES, 'UTF-8') ?></span>
                        <?php else: ?>
                            <span class="inline-block rounded-full bg-green-100 px-3 py-1 text-xs font-bold text-green-700 dark:bg-green-950/30 dark:text-green-400">يعمل حالياً</span>
                        <?php endif; ?>
                    </td>
                    <td class="px-4 py-3 text-center">
                        <div class="flex flex-col items-stretch gap-1.5">
                            <button type="button"
                                    class="js-open-log-modal inline-flex items-center justify-center gap-1.5 rounded-lg border border-gray-200 px-2.5 py-1.5 text-xs font-semibold text-gray-500 transition hover:border-brand hover:bg-blue-50 hover:text-brand dark:border-gray-700 dark:text-gray-400 dark:hover:border-blue-700 dark:hover:bg-blue-950/30 dark:hover:text-blue-300"
                                    data-id="<?= (int) $d['id'] ?>"
                                    data-name="<?= htmlspecialchars($d['full_name'], ENT_QUOTES, 'UTF-8') ?>"
                                    title="سجل النشاط">
                                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 1 1-2.64-6.36"/><path stroke-linecap="round" stroke-linejoin="round" d="M21 3v4h-4"/></svg>
                                السجل
                            </button>
                    <?php if (can_manage_status()): ?>
                            <button type="button"
                                    class="js-open-status-modal rounded-lg border border-gray-200 px-3 py-1.5 text-xs font-bold text-brand transition hover:border-brand dark:border-gray-700"
                                    data-id="<?= (int) $d['id'] ?>"
                                    data-name="<?= htmlspecialchars($d['full_name'], ENT_QUOTES, 'UTF-8') ?>"
                                    data-contacted="<?= (int) $d['is_contacted'] ?>"
                                    data-code="<?= htmlspecialchars((string) $d['delegate_code'], ENT_QUOTES, 'UTF-8') ?>">
                                تعديل الحالة
                            </button>
                            <?php if ($d['stopped_working_at'] !== null): ?>
                            <button type="button"
                                    class="js-toggle-delegate-status rounded-lg border border-green-200 px-3 py-1.5 text-xs font-bold text-green-700 transition hover:bg-green-50 dark:border-green-900/50 dark:text-green-400 dark:hover:bg-green-950/30"
                                    data-id="<?= (int) $d['id'] ?>"
                                    data-action="resume"
                                    data-token="<?= htmlspecialchars($token, ENT_QUOTES, 'UTF-8') ?>"
                                    data-confirm="هل تريد إعادة تفعيل هذا المندوب؟">
                                إعادة التفعيل
                            </button>
                            <?php else: ?>
                            <button type="button"
                                    class="js-open-stop-modal rounded-lg border border-red-200 px-3 py-1.5 text-xs font-bold text-red-600 transition hover:bg-red-50 dark:border-red-900/50 dark:text-red-400 dark:hover:bg-red-950/30"
                                    data-id="<?= (int) $d['id'] ?>"
                                    data-action="stop"
                                    data-token="<?= htmlspecialchars($token, ENT_QUOTES, 'UTF-8') ?>"
                                    data-name="<?= htmlspecialchars($d['full_name'], ENT_QUOTES, 'UTF-8') ?>">
                                إيقاف عن العمل
                            </button>
                            <?php endif; ?>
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
            لا يوجد مناديب نشطون بعد — سيظهر المتقدم هنا تلقائياً بعد تأكيد التواصل معه وإدخال "كود المندوب" من صفحة المتقدمين.
        </p>
    <?php endif; ?>

    <!-- بطاقات الجوال -->
    <div class="flex flex-col gap-3 p-4 md:hidden">
        <?php foreach ($delegates as $d): ?>
        <div class="rounded-xl border border-gray-200 bg-white dark:border-gray-700 dark:bg-gray-800">
            <div class="flex items-center justify-between gap-3 px-4 py-3">
                <div class="min-w-0">
                    <p class="truncate font-bold text-gray-900 dark:text-white"><?= htmlspecialchars($d['full_name'], ENT_QUOTES, 'UTF-8') ?></p>
                    <p class="truncate text-xs text-gray-500"><?= htmlspecialchars($d['city'], ENT_QUOTES, 'UTF-8') ?> · <span dir="ltr"><?= htmlspecialchars($d['phone'], ENT_QUOTES, 'UTF-8') ?></span></p>
                    <p class="mt-1"><?= source_badge($d['source']) ?></p>
                </div>
                <span class="shrink-0 rounded-full bg-brand/10 px-3 py-1 text-xs font-bold text-brand dark:bg-brand-light/10 dark:text-brand-light"><?= htmlspecialchars($d['delegate_code'], ENT_QUOTES, 'UTF-8') ?></span>
            </div>
            <div class="space-y-2 border-t border-gray-100 px-4 py-3 text-sm dark:border-gray-700">
                <div class="flex justify-between gap-3"><span class="text-gray-500">تاريخ التواصل</span><span><?= htmlspecialchars(format_date_arabic($d['called_at']), ENT_QUOTES, 'UTF-8') ?></span></div>
                <div class="flex justify-between gap-3"><span class="text-gray-500">تاريخ بدء العمل</span><span><?= htmlspecialchars(format_date_arabic($d['started_working_at']), ENT_QUOTES, 'UTF-8') ?></span></div>
                <div class="flex items-center justify-between gap-3 border-t border-gray-100 pt-2 dark:border-gray-700">
                    <span class="text-gray-500">حالة العمل</span>
                    <?php if ($d['stopped_working_at'] !== null): ?>
                        <span class="rounded-full bg-red-100 px-2 py-0.5 text-xs font-bold text-red-700 dark:bg-red-950/30 dark:text-red-400">متوقف منذ <?= htmlspecialchars(format_date_arabic($d['stopped_working_at']), ENT_QUOTES, 'UTF-8') ?></span>
                    <?php else: ?>
                        <span class="rounded-full bg-green-100 px-2 py-0.5 text-xs font-bold text-green-700 dark:bg-green-950/30 dark:text-green-400">يعمل حالياً</span>
                    <?php endif; ?>
                </div>
                <?php if (can_manage_status()): ?>
                <button type="button"
                        class="js-open-status-modal w-full rounded-xl border border-gray-200 px-3 py-2 text-xs font-bold text-brand transition hover:border-brand dark:border-gray-700"
                        data-id="<?= (int) $d['id'] ?>"
                        data-name="<?= htmlspecialchars($d['full_name'], ENT_QUOTES, 'UTF-8') ?>"
                        data-contacted="<?= (int) $d['is_contacted'] ?>"
                        data-code="<?= htmlspecialchars((string) $d['delegate_code'], ENT_QUOTES, 'UTF-8') ?>">
                    تعديل الحالة
                </button>
                <?php if ($d['stopped_working_at'] !== null): ?>
                <button type="button"
                        class="js-toggle-delegate-status w-full rounded-xl border border-green-200 px-3 py-2 text-xs font-bold text-green-700 transition hover:bg-green-50 dark:border-green-900/50 dark:text-green-400 dark:hover:bg-green-950/30"
                        data-id="<?= (int) $d['id'] ?>"
                        data-action="resume"
                        data-token="<?= htmlspecialchars($token, ENT_QUOTES, 'UTF-8') ?>"
                        data-confirm="هل تريد إعادة تفعيل هذا المندوب؟">
                    إعادة التفعيل
                </button>
                <?php else: ?>
                <button type="button"
                        class="js-open-stop-modal w-full rounded-xl border border-red-200 px-3 py-2 text-xs font-bold text-red-600 transition hover:bg-red-50 dark:border-red-900/50 dark:text-red-400 dark:hover:bg-red-950/30"
                        data-id="<?= (int) $d['id'] ?>"
                        data-action="stop"
                        data-token="<?= htmlspecialchars($token, ENT_QUOTES, 'UTF-8') ?>"
                        data-confirm="هل أنت متأكد من إيقاف هذا المندوب عن العمل؟">
                    إيقاف عن العمل
                </button>
                <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
        <?php endforeach; ?>
        <?php if ($total === 0): ?>
            <p class="py-6 text-center text-sm text-gray-500">لا يوجد مناديب نشطون بعد.</p>
        <?php endif; ?>
    </div>
</div>

<?php if (can_manage_status()): ?>
<!-- نافذة سبب الإيقاف -->
<div id="stop-reason-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/40 p-4">
    <div class="w-full max-w-md rounded-2xl border border-gray-200 bg-white p-5 shadow-xl dark:border-gray-700 dark:bg-gray-900">
        <div class="mb-1 flex items-center justify-between">
            <h3 class="text-base font-extrabold text-gray-900 dark:text-white">إيقاف المندوب عن العمل</h3>
            <button type="button" id="stop-modal-close" class="rounded-lg p-1 text-gray-400 transition hover:text-gray-600 dark:hover:text-gray-200">✕</button>
        </div>
        <p class="mb-4 text-sm text-gray-500 dark:text-gray-400">المندوب: <span id="stop-modal-name" class="font-bold text-gray-800 dark:text-gray-200"></span></p>
        <div class="space-y-4">
            <div>
                <label class="mb-1.5 block text-sm font-semibold text-gray-600 dark:text-gray-300">سبب الإيقاف <span class="text-red-500">*</span></label>
                <textarea id="stop-reason-input" rows="3" maxlength="500" placeholder="اكتب سبب الإيقاف..."
                          class="w-full rounded-xl border border-gray-200 bg-gray-50 px-4 py-2.5 text-sm outline-none focus:border-brand focus:ring-2 focus:ring-blue-100 dark:border-gray-700 dark:bg-gray-800 dark:focus:ring-blue-900"></textarea>
            </div>
            <p id="stop-modal-msg" class="hidden text-sm font-bold text-red-600"></p>
            <div class="flex items-center justify-end gap-2 pt-1">
                <button type="button" id="stop-modal-cancel"
                        class="rounded-xl border border-gray-200 px-4 py-2.5 text-sm font-bold text-gray-600 transition hover:border-brand hover:text-brand dark:border-gray-700 dark:text-gray-300">
                    إلغاء
                </button>
                <button type="button" id="stop-modal-submit"
                        class="rounded-xl bg-red-600 px-5 py-2.5 text-sm font-bold text-white transition hover:bg-red-700 disabled:opacity-60">
                    تأكيد الإيقاف
                </button>
            </div>
        </div>
    </div>
</div>

<!-- نافذة تحديث حالة التواصل (نفس النافذة المستخدمة في صفحة المتقدمين) -->
<div id="status-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/40 p-4">
    <div class="w-full max-w-md rounded-2xl border border-gray-200 bg-white p-5 shadow-xl dark:border-gray-700 dark:bg-gray-900">
        <div class="mb-1 flex items-center justify-between">
            <h3 class="text-base font-extrabold text-gray-900 dark:text-white">تحديث حالة التواصل</h3>
            <button type="button" id="status-modal-close" class="rounded-lg p-1 text-gray-400 transition hover:text-gray-600 dark:hover:text-gray-200">✕</button>
        </div>
        <p class="mb-4 text-sm text-gray-500 dark:text-gray-400">المندوب: <span id="status-modal-name" class="font-bold text-gray-800 dark:text-gray-200"></span></p>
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
            <div id="status-delegate-code-wrap" class="hidden">
                <label class="mb-1.5 block text-sm font-semibold text-gray-600 dark:text-gray-300">كود المندوب <span class="font-normal text-gray-400">(اختياري)</span></label>
                <input type="text" name="delegate_code" id="status-delegate-code" maxlength="50" placeholder="أدخل كود المندوب"
                       class="w-full rounded-xl border border-gray-200 bg-gray-50 px-4 py-2.5 text-sm outline-none focus:border-brand focus:ring-2 focus:ring-blue-100 dark:border-gray-700 dark:bg-gray-800 dark:focus:ring-blue-900">
                <p class="mt-1.5 text-xs text-gray-500 dark:text-gray-400">لمسح الكود وإرجاع هذا الشخص إلى قائمة "المتقدمين"، أفرغ هذا الحقل ثم احفظ.</p>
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

<?php require __DIR__ . '/includes/layout_end.php'; ?>
