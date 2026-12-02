<?php
require_once __DIR__ . '/includes/auth.php';
require_login();
if (!can_view_debts()) {
    header('Location: index.php');
    exit;
}
require_once __DIR__ . '/includes/config_loader.php';

// ---- جلب جميع الصفحات ----
function fetch_all_captains(): array
{
    $all = [];
    $cursor = null;
    $page   = 0;

    do {
        $url = CAPTAINS_API_URL;
        if ($cursor !== null) {
            $url .= (str_contains($url, '?') ? '&' : '?') . 'cursor=' . urlencode($cursor);
        }
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 20,
            CURLOPT_HTTPHEADER     => ['Accept: application/json', 'X-API-TOKEN: ' . CAPTAINS_API_TOKEN],
        ]);
        $body  = curl_exec($ch);
        $code  = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err   = curl_error($ch);
        curl_close($ch);

        if ($err)       return ['error' => 'cURL: ' . $err];
        if ($code != 200) return ['error' => 'HTTP ' . $code];

        $json = json_decode($body, true);
        if ($json === null) return ['error' => 'JSON parse error'];

        $rows = isset($json['data']) && is_array($json['data']) ? $json['data']
              : (is_array($json) && isset($json[0]) ? $json : []);
        $all = array_merge($all, $rows);

        $cursor = $json['next_cursor'] ?? $json['meta']['next_cursor'] ?? null;
        if (!$cursor && isset($json['next_page_url']) && $json['next_page_url']) {
            parse_str(parse_url($json['next_page_url'], PHP_URL_QUERY), $q);
            $cursor = $q['cursor'] ?? null;
        }
        $page++;
    } while ($cursor && $page < 50);

    return ['data' => $all];
}

$result   = fetch_all_captains();
$apiError = $result['error'] ?? null;
$allCaptains = $result['data'] ?? [];

// ---- الفلاتر ----
$fStatus     = trim($_GET['status']       ?? '');
$fSearch     = trim($_GET['q']            ?? '');
$fZeroPeriod = trim($_GET['zero_period']  ?? ''); // فترة آخر تصفير (نسبية)
$fRegFrom    = trim($_GET['reg_from']     ?? '');
$fRegTo      = trim($_GET['reg_to']       ?? '');
$fBalMin     = trim($_GET['bal_min']      ?? '');
$fBalMax     = trim($_GET['bal_max']      ?? '');

$captains = $allCaptains;

// فلتر الحالة
if ($fStatus !== '') {
    $captains = array_values(array_filter($captains, fn($c) => ($c['status'] ?? '') === $fStatus));
}

// فلتر البحث النصي
if ($fSearch !== '') {
    $s = mb_strtolower($fSearch);
    $captains = array_values(array_filter($captains, fn($c) =>
        str_contains(mb_strtolower($c['name']  ?? ''), $s) ||
        str_contains($c['phone'] ?? '', $s) ||
        str_contains($c['code']  ?? $c['captain_code'] ?? '', $s)
    ));
}

// مساعد: تحويل التاريخ إلى YYYY-MM-DD
function parseDate(string $raw): string {
    $raw = trim($raw);
    if ($raw === '' || $raw === 'لا يوجد' || $raw === 'N/A') return '';
    $formats = ['Y-m-d\TH:i:s.u\Z', 'Y-m-d\TH:i:s\Z', 'Y-m-d H:i:s', 'Y-m-d', 'd/m/Y', 'm/d/Y'];
    foreach ($formats as $fmt) {
        $dt = DateTime::createFromFormat($fmt, $raw);
        if ($dt !== false) return $dt->format('Y-m-d');
    }
    try { return (new DateTime($raw))->format('Y-m-d'); } catch (Exception $e) { return ''; }
}

// مساعد: تحويل النص النسبي ("منذ X أيام/أشهر...") إلى عدد الأيام تقريباً
function parseRelativeDays(string $raw): ?int {
    $raw = trim($raw);
    if ($raw === '' || $raw === 'لا يوجد') return null;
    if (preg_match('/منذ\s+(\d+)\s+يوم/', $raw, $m)) return (int)$m[1];
    if (str_contains($raw, 'يومين'))   return 2;
    if (str_contains($raw, 'يوم'))     return 1;
    if (preg_match('/منذ\s+(\d+)\s+أيام/', $raw, $m)) return (int)$m[1];
    if (str_contains($raw, 'أسبوعين')) return 14;
    if (str_contains($raw, 'أسبوع'))   return 7;
    if (preg_match('/منذ\s+(\d+)\s+أشهر/', $raw, $m)) return (int)$m[1] * 30;
    if (str_contains($raw, 'شهرين'))   return 60;
    if (str_contains($raw, 'شهر'))     return 30;
    if (preg_match('/منذ\s+(\d+)\s+سن/', $raw, $m)) return (int)$m[1] * 365;
    if (str_contains($raw, 'سنتين'))   return 730;
    if (str_contains($raw, 'سنة') || str_contains($raw, 'عام')) return 365;
    return 0; // نص غير معروف — نعامله كـ "لديه تاريخ"
}

// فلتر آخر تصفير — يُظهر من مضى على تصفيره أكثر من الفترة المحددة
if ($fZeroPeriod !== '') {
    $captains = array_values(array_filter($captains, function ($c) use ($fZeroPeriod) {
        $raw  = (string)($c['last_zero_order_balance_date'] ?? '');
        $days = parseRelativeDays($raw);
        if ($fZeroPeriod === 'none') return $days === null;
        if ($days === null) return false;
        return $days > (int)$fZeroPeriod;
    }));
}

// فلتر تاريخ التسجيل
if ($fRegFrom !== '' || $fRegTo !== '') {
    $captains = array_values(array_filter($captains, function ($c) use ($fRegFrom, $fRegTo) {
        $d = parseDate((string)($c['registered_at'] ?? ''));
        if ($d === '') return false;
        if ($fRegFrom !== '' && $d < $fRegFrom) return false;
        if ($fRegTo   !== '' && $d > $fRegTo)   return false;
        return true;
    }));
}

// فلتر قيمة رصيد الطلبات
if ($fBalMin !== '' || $fBalMax !== '') {
    $captains = array_values(array_filter($captains, function ($c) use ($fBalMin, $fBalMax) {
        $v = (float)($c['order_balance'] ?? 0);
        if ($fBalMin !== '' && $v < (float)$fBalMin) return false;
        if ($fBalMax !== '' && $v > (float)$fBalMax) return false;
        return true;
    }));
}

$shown = count($captains);
$total = count($allCaptains);

// ترتيب: أكبر رصيد (أكثر ديناً) أولاً
usort($captains, fn($a, $b) => (float)($b['order_balance'] ?? 0) <=> (float)($a['order_balance'] ?? 0));

// ---- إحصائيات تتحدث مع الفلتر ----
$activeCount   = count(array_filter($captains, fn($c) => ($c['status'] ?? '') === 'active'));
$archivedCount = count(array_filter($captains, fn($c) => ($c['status'] ?? '') === 'archived'));
$inDebt        = count(array_filter($captains, fn($c) => (float)($c['order_balance'] ?? 0) > 0));
$totalDebt     = array_sum(array_map(fn($c) => max(0.0, (float)($c['order_balance'] ?? 0)), $captains));

$anyFilter = ($fStatus || $fSearch || $fZeroPeriod || $fRegFrom || $fRegTo || $fBalMin || $fBalMax);

$activePage   = 'debts';
$docTitle     = 'ديون المناديب — captain';
$breadcrumbs  = [['label' => 'الصفحة الرئيسية', 'url' => 'index.php'], ['label' => 'المناديب', 'url' => 'representatives.php'], ['label' => 'ديون المناديب', 'url' => null]];
$pageTitle    = 'ديون المناديب';
$pageSubtitle = 'بيانات مستوردة من نظام nawris';
require __DIR__ . '/includes/layout_start.php';

function status_badge(string $status): string {
    return match($status) {
        'active'   => '<span class="inline-block rounded-full bg-green-100 px-2 py-0.5 text-xs font-bold text-green-700 dark:bg-green-950/30 dark:text-green-400">نشط</span>',
        'inactive' => '<span class="inline-block rounded-full bg-gray-100 px-2 py-0.5 text-xs font-bold text-gray-600 dark:bg-gray-800 dark:text-gray-300">غير نشط</span>',
        'archived' => '<span class="inline-block rounded-full bg-yellow-100 px-2 py-0.5 text-xs font-bold text-yellow-700 dark:bg-yellow-950/30 dark:text-yellow-400">مؤرشف</span>',
        'blocked'  => '<span class="inline-block rounded-full bg-red-100 px-2 py-0.5 text-xs font-bold text-red-700 dark:bg-red-950/30 dark:text-red-400">محظور</span>',
        default    => '<span class="inline-block rounded-full bg-gray-100 px-2 py-0.5 text-xs font-bold text-gray-500">' . htmlspecialchars($status) . '</span>',
    };
}

function balance_badge(mixed $balance): string {
    $v = (float)($balance ?? 0);
    if ($v > 0) return '<span class="inline-block rounded-full bg-red-100 px-3 py-1 text-xs font-bold text-red-700 dark:bg-red-950/30 dark:text-red-400">' . number_format($v, 2) . ' دين</span>';
    if ($v < 0) return '<span class="inline-block rounded-full bg-green-100 px-3 py-1 text-xs font-bold text-green-700 dark:bg-green-950/30 dark:text-green-400">' . number_format(abs($v), 2) . ' رصيد</span>';
    return '<span class="text-xs text-gray-400">0.00</span>';
}

function fmt_date(string $raw): string {
    $d = parseDate($raw);
    return $d !== '' ? $d : ($raw ?: 'لا يوجد');
}
?>

<?php if ($apiError): ?>
<div class="rounded-2xl border border-red-200 bg-red-50 px-5 py-4 text-sm font-semibold text-red-700">
    تعذّر جلب البيانات: <?= htmlspecialchars($apiError) ?>
</div>
<?php else: ?>

<!-- إحصائيات -->
<div class="mb-4 grid grid-cols-2 gap-3 sm:grid-cols-5">
    <div class="rounded-2xl border border-gray-200 bg-white p-4 text-center shadow-sm dark:border-gray-800 dark:bg-gray-900">
        <p class="text-2xl font-extrabold text-gray-900 dark:text-white"><?= $shown ?><?php if ($anyFilter): ?><span class="text-sm font-normal text-gray-400"> / <?= $total ?></span><?php endif; ?></p>
        <p class="mt-0.5 text-xs text-gray-500"><?= $anyFilter ? 'نتائج الفلتر / الكل' : 'الإجمالي' ?></p>
    </div>
    <div class="rounded-2xl border border-green-200 bg-white p-4 text-center shadow-sm dark:border-green-900/30 dark:bg-gray-900">
        <p class="text-2xl font-extrabold text-green-700 dark:text-green-400"><?= $activeCount ?></p>
        <p class="mt-0.5 text-xs text-gray-500">نشطون</p>
    </div>
    <div class="rounded-2xl border border-yellow-200 bg-white p-4 text-center shadow-sm dark:border-yellow-900/30 dark:bg-gray-900">
        <p class="text-2xl font-extrabold text-yellow-700 dark:text-yellow-400"><?= $archivedCount ?></p>
        <p class="mt-0.5 text-xs text-gray-500">مؤرشفون</p>
    </div>
    <div class="rounded-2xl border border-red-200 bg-white p-4 text-center shadow-sm dark:border-red-900/30 dark:bg-gray-900">
        <p class="text-2xl font-extrabold text-red-700 dark:text-red-400"><?= $inDebt ?></p>
        <p class="mt-0.5 text-xs text-gray-500">لديهم ديون</p>
    </div>
    <div class="rounded-2xl border border-orange-200 bg-white p-4 text-center shadow-sm dark:border-orange-900/30 dark:bg-gray-900">
        <p class="text-xl font-extrabold text-orange-700 dark:text-orange-400"><?= number_format($totalDebt, 2) ?></p>
        <p class="mt-0.5 text-xs text-gray-500">إجمالي الديون</p>
    </div>
</div>

<?php if ($anyFilter && $shown === 0): ?>
<div class="mb-4 rounded-xl border border-yellow-200 bg-yellow-50 px-4 py-3 text-sm text-yellow-800 dark:border-yellow-900/40 dark:bg-yellow-950/20 dark:text-yellow-400">
    ⚠️ لا توجد نتائج مطابقة للفلتر الحالي.
    <?php if ($fZeroFrom || $fZeroTo): ?>
    فلتر "آخر تصفير" يُظهر فقط المناديب الذين لديهم تاريخ تصفير فعلي — المناديب الذين قيمته "لا يوجد" لا يظهرون في هذا الفلتر.
    <?php endif; ?>
</div>
<?php endif; ?>

<div class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm dark:border-gray-800 dark:bg-gray-900">

    <!-- شريط البحث + زر تصفية -->
    <div class="border-b border-gray-100 p-4 dark:border-gray-800">
        <form method="get" id="filter-form">
            <div class="flex flex-wrap items-center gap-2">
                <!-- بحث -->
                <input type="search" name="q" value="<?= htmlspecialchars($fSearch) ?>"
                       placeholder="ابحث بالاسم أو الهاتف أو الكود..."
                       class="flex-1 min-w-[200px] rounded-xl border border-gray-200 bg-gray-50 px-4 py-2.5 text-sm outline-none focus:border-brand dark:border-gray-700 dark:bg-gray-800">

                <!-- زر تصفية -->
                <button type="button" id="filter-toggle-btn"
                        class="inline-flex items-center gap-2 rounded-xl border border-gray-200 bg-white px-4 py-2.5 text-sm font-semibold text-gray-700 transition hover:border-brand hover:text-brand dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200 <?= $anyFilter ? 'border-brand text-brand' : '' ?>">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M7 12h10M10 18h4"/></svg>
                    تصفية
                    <?php if ($anyFilter): ?><span class="inline-flex h-5 w-5 items-center justify-center rounded-full bg-brand text-[10px] font-bold text-white">!</span><?php endif; ?>
                </button>

                <button type="submit" class="rounded-xl bg-brand px-4 py-2.5 text-sm font-bold text-white hover:bg-brand-dark">بحث</button>

                <?php if ($anyFilter): ?>
                <a href="debts.php" class="rounded-xl border border-gray-200 px-3 py-2.5 text-sm font-semibold text-gray-500 hover:border-brand hover:text-brand dark:border-gray-700">مسح الكل</a>
                <?php endif; ?>

                <select id="debts-page-size"
                        class="rounded-xl border border-gray-200 bg-gray-50 px-3 py-2 text-sm outline-none focus:border-brand dark:border-gray-700 dark:bg-gray-800">
                    <option value="50">عرض 50</option>
                    <option value="100">عرض 100</option>
                    <option value="150">عرض 150</option>
                    <option value="200">عرض 200</option>
                    <option value="500">عرض 500</option>
                    <option value="0">عرض الكل (<?= $shown ?>)</option>
                </select>
                <span class="mr-auto text-xs text-gray-400" id="debts-pagination-info"><?= $shown ?> من <?= $total ?></span>
            </div>

            <!-- لوحة الفلاتر المنسدلة -->
            <div id="filter-panel" class="<?= $anyFilter ? '' : 'hidden' ?> mt-4 grid gap-4 rounded-xl border border-gray-200 bg-gray-50 p-4 dark:border-gray-700 dark:bg-gray-800/50 sm:grid-cols-2 lg:grid-cols-3">

                <!-- الحالة -->
                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-gray-500 dark:text-gray-400">الحالة</label>
                    <select name="status" class="w-full rounded-xl border border-gray-200 bg-white px-3 py-2 text-sm outline-none focus:border-brand dark:border-gray-700 dark:bg-gray-900">
                        <option value="" <?= $fStatus === '' ? 'selected' : '' ?>>كل الحالات</option>
                        <option value="active"   <?= $fStatus === 'active'   ? 'selected' : '' ?>>نشط</option>
                        <option value="inactive" <?= $fStatus === 'inactive' ? 'selected' : '' ?>>غير نشط</option>
                        <option value="archived" <?= $fStatus === 'archived' ? 'selected' : '' ?>>مؤرشف</option>
                        <option value="blocked"  <?= $fStatus === 'blocked'  ? 'selected' : '' ?>>محظور</option>
                    </select>
                </div>

                <!-- قيمة رصيد الطلبات -->
                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-gray-500 dark:text-gray-400">رصيد الطلبات — من / إلى</label>
                    <div class="flex gap-2">
                        <input type="number" name="bal_min" value="<?= htmlspecialchars($fBalMin) ?>" placeholder="من"
                               step="0.01" class="w-full rounded-xl border border-gray-200 bg-white px-3 py-2 text-sm outline-none focus:border-brand dark:border-gray-700 dark:bg-gray-900">
                        <input type="number" name="bal_max" value="<?= htmlspecialchars($fBalMax) ?>" placeholder="إلى"
                               step="0.01" class="w-full rounded-xl border border-gray-200 bg-white px-3 py-2 text-sm outline-none focus:border-brand dark:border-gray-700 dark:bg-gray-900">
                    </div>
                </div>

                <!-- آخر تصفير — فترة نسبية -->
                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-gray-500 dark:text-gray-400">آخر تصفير</label>
                    <select name="zero_period" class="w-full rounded-xl border border-gray-200 bg-white px-3 py-2 text-sm outline-none focus:border-brand dark:border-gray-700 dark:bg-gray-900">
                        <option value="" <?= $fZeroPeriod === '' ? 'selected' : '' ?>>كل الفترات</option>
                        <option value="1"   <?= $fZeroPeriod === '1'   ? 'selected' : '' ?>>منذ أكثر من يوم</option>
                        <option value="2"   <?= $fZeroPeriod === '2'   ? 'selected' : '' ?>>منذ أكثر من يومين</option>
                        <option value="7"   <?= $fZeroPeriod === '7'   ? 'selected' : '' ?>>منذ أكثر من أسبوع</option>
                        <option value="14"  <?= $fZeroPeriod === '14'  ? 'selected' : '' ?>>منذ أكثر من أسبوعين</option>
                        <option value="30"  <?= $fZeroPeriod === '30'  ? 'selected' : '' ?>>منذ أكثر من شهر</option>
                        <option value="60"  <?= $fZeroPeriod === '60'  ? 'selected' : '' ?>>منذ أكثر من شهرين</option>
                        <option value="90"  <?= $fZeroPeriod === '90'  ? 'selected' : '' ?>>منذ أكثر من 3 أشهر</option>
                        <option value="180" <?= $fZeroPeriod === '180' ? 'selected' : '' ?>>منذ أكثر من 6 أشهر</option>
                        <option value="365" <?= $fZeroPeriod === '365' ? 'selected' : '' ?>>منذ أكثر من سنة</option>
                        <option value="none" <?= $fZeroPeriod === 'none' ? 'selected' : '' ?>>لا يوجد تاريخ تصفير</option>
                    </select>
                </div>

                <!-- تاريخ التسجيل -->
                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-gray-500 dark:text-gray-400">تاريخ التسجيل — من / إلى</label>
                    <div class="flex gap-2">
                        <input type="date" name="reg_from" value="<?= htmlspecialchars($fRegFrom) ?>"
                               class="w-full rounded-xl border border-gray-200 bg-white px-2 py-2 text-sm outline-none focus:border-brand dark:border-gray-700 dark:bg-gray-900">
                        <input type="date" name="reg_to" value="<?= htmlspecialchars($fRegTo) ?>"
                               class="w-full rounded-xl border border-gray-200 bg-white px-2 py-2 text-sm outline-none focus:border-brand dark:border-gray-700 dark:bg-gray-900">
                    </div>
                </div>

                <!-- زر تطبيق -->
                <div class="flex items-end sm:col-span-2 lg:col-span-1">
                    <button type="submit" class="w-full rounded-xl bg-brand py-2.5 text-sm font-bold text-white hover:bg-brand-dark">تطبيق الفلاتر</button>
                </div>
            </div>
        </form>
    </div>

    <!-- جدول سطح المكتب -->
    <div class="hidden overflow-x-auto md:block">
        <table class="w-full border-collapse text-sm" id="debts-table">
            <thead>
                <tr class="border-b border-gray-200 bg-blue-50 text-brand dark:border-gray-700 dark:bg-blue-950/30">
                    <th class="px-3 py-3 text-center font-bold">#</th>
                    <th class="px-4 py-3 text-center font-bold">الاسم</th>
                    <th class="px-4 py-3 text-center font-bold">الهاتف</th>
                    <th class="px-4 py-3 text-center font-bold">الكود</th>
                    <th class="px-4 py-3 text-center font-bold">الحالة</th>
                    <th class="px-4 py-3 text-center font-bold">رصيد الطلبات</th>
                    <th class="px-4 py-3 text-center font-bold">آخر تصفير</th>
                    <th class="px-4 py-3 text-center font-bold">تاريخ التسجيل</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                <?php foreach ($captains as $i => $c): ?>
                <tr class="<?= $i % 2 === 0 ? 'bg-white dark:bg-gray-900' : 'bg-gray-50 dark:bg-gray-900/50' ?> hover:bg-blue-50/40 dark:hover:bg-blue-950/20">
                    <td class="px-3 py-3 text-center text-xs text-gray-400"><?= $i + 1 ?></td>
                    <td class="px-4 py-3 text-center font-medium"><?= htmlspecialchars($c['name'] ?? '—') ?></td>
                    <td class="px-4 py-3 text-center whitespace-nowrap" dir="ltr"><?= htmlspecialchars($c['phone'] ?? '—') ?></td>
                    <td class="px-4 py-3 text-center"><span class="inline-block rounded-full bg-brand/10 px-2 py-0.5 text-xs font-bold text-brand"><?= htmlspecialchars($c['code'] ?? $c['captain_code'] ?? '—') ?></span></td>
                    <td class="px-4 py-3 text-center"><?= status_badge($c['status'] ?? '') ?></td>
                    <td class="px-4 py-3 text-center"><?= balance_badge($c['order_balance'] ?? 0) ?></td>
                    <td class="px-4 py-3 text-center text-xs <?= ($c['last_zero_order_balance_date'] ?? 'لا يوجد') === 'لا يوجد' ? 'text-gray-400' : 'text-gray-600 dark:text-gray-400' ?>"><?= htmlspecialchars($c['last_zero_order_balance_date'] ?? 'لا يوجد') ?></td>
                    <td class="px-4 py-3 text-center text-xs text-gray-600 dark:text-gray-400 whitespace-nowrap"><?= htmlspecialchars(fmt_date($c['registered_at'] ?? '')) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <?php if ($shown === 0): ?>
    <p class="py-10 text-center text-sm text-gray-500">لا توجد نتائج مطابقة.</p>
    <?php endif; ?>

    <!-- شريط الترقيم -->
    <?php if ($shown > 0): ?>
    <div id="debts-pagination-bar" class="flex flex-col items-center justify-between gap-3 border-t border-gray-100 px-5 py-4 sm:flex-row dark:border-gray-800">
        <p id="debts-pagination-info-bottom" class="text-xs font-medium text-gray-500 dark:text-gray-400"></p>
        <div class="flex items-center gap-2">
            <button id="debts-page-prev" type="button"
                    class="rounded-xl border border-gray-200 px-3 py-2 text-sm font-bold text-gray-600 transition hover:border-brand hover:text-brand disabled:cursor-not-allowed disabled:opacity-40 dark:border-gray-700 dark:text-gray-300">
                ‹ السابق
            </button>
            <span id="debts-page-indicator" class="min-w-[64px] text-center text-sm font-bold text-gray-700 dark:text-gray-200">1 / 1</span>
            <button id="debts-page-next" type="button"
                    class="rounded-xl border border-gray-200 px-3 py-2 text-sm font-bold text-gray-600 transition hover:border-brand hover:text-brand disabled:cursor-not-allowed disabled:opacity-40 dark:border-gray-700 dark:text-gray-300">
                التالي ›
            </button>
        </div>
    </div>
    <?php endif; ?>

    <!-- بطاقات الجوال -->
    <div class="flex flex-col gap-3 p-4 md:hidden" id="debts-cards">
        <?php foreach ($captains as $c): ?>
        <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-800">
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <p class="font-bold text-gray-900 dark:text-white"><?= htmlspecialchars($c['name'] ?? '—') ?></p>
                    <p class="text-xs text-gray-500" dir="ltr"><?= htmlspecialchars($c['phone'] ?? '') ?></p>
                </div>
                <span class="shrink-0 rounded-full bg-brand/10 px-2 py-0.5 text-xs font-bold text-brand"><?= htmlspecialchars($c['code'] ?? $c['captain_code'] ?? '') ?></span>
            </div>
            <div class="mt-3 space-y-1.5 text-sm">
                <div class="flex items-center justify-between"><span class="text-gray-500">الحالة</span><?= status_badge($c['status'] ?? '') ?></div>
                <div class="flex items-center justify-between"><span class="text-gray-500">رصيد الطلبات</span><?= balance_badge($c['order_balance'] ?? 0) ?></div>
                <div class="flex items-center justify-between"><span class="text-gray-500">آخر تصفير</span><span class="text-xs"><?= htmlspecialchars($c['last_zero_order_balance_date'] ?? 'لا يوجد') ?></span></div>
                <div class="flex items-center justify-between"><span class="text-gray-500">تسجيل</span><span class="text-xs"><?= htmlspecialchars(fmt_date($c['registered_at'] ?? '')) ?></span></div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</div>
<?php endif; ?>

<script>
(function () {
    // ---- فتح/إغلاق لوحة الفلاتر ----
    var filterBtn   = document.getElementById('filter-toggle-btn');
    var filterPanel = document.getElementById('filter-panel');
    if (filterBtn && filterPanel) {
        filterBtn.addEventListener('click', function () { filterPanel.classList.toggle('hidden'); });
    }

    // ---- ترقيم الصفحات ----
    var pageSizeEl  = document.getElementById('debts-page-size');
    var tableRows   = Array.prototype.slice.call(document.querySelectorAll('#debts-table tbody tr'));
    var cardItems   = Array.prototype.slice.call(document.querySelectorAll('#debts-cards > div'));
    var infoTop     = document.getElementById('debts-pagination-info');
    var infoBottom  = document.getElementById('debts-pagination-info-bottom');
    var indicator   = document.getElementById('debts-page-indicator');
    var prevBtn     = document.getElementById('debts-page-prev');
    var nextBtn     = document.getElementById('debts-page-next');

    var currentPage = 1;
    var perPage     = 50;
    var totalPages  = 1;
    var total       = tableRows.length;

    function showRange(items, start, end) {
        items.forEach(function (el, i) {
            el.style.display = (i >= start && i < end) ? '' : 'none';
        });
    }

    function render() {
        totalPages = perPage > 0 ? Math.max(1, Math.ceil(total / perPage)) : 1;
        if (currentPage > totalPages) currentPage = totalPages;
        if (currentPage < 1) currentPage = 1;

        var start = perPage > 0 ? (currentPage - 1) * perPage : 0;
        var end   = perPage > 0 ? start + perPage : total;

        showRange(tableRows, start, end);
        showRange(cardItems, start, end);

        var from = total === 0 ? 0 : start + 1;
        var to   = Math.min(end, total);
        var info = total === 0 ? 'لا توجد نتائج'
                 : (perPage <= 0 ? 'عرض كل النتائج — ' + total + ' سجل'
                 : 'عرض ' + from + '–' + to + ' من ' + total + ' سجل');

        if (infoTop)    infoTop.textContent    = total + ' نتيجة';
        if (infoBottom) infoBottom.textContent = info;
        if (indicator)  indicator.textContent  = currentPage + ' / ' + totalPages;
        if (prevBtn)    prevBtn.disabled = currentPage <= 1;
        if (nextBtn)    nextBtn.disabled = currentPage >= totalPages;
    }

    if (pageSizeEl) {
        pageSizeEl.addEventListener('change', function () {
            perPage = parseInt(pageSizeEl.value, 10) || 0;
            currentPage = 1;
            render();
        });
    }
    if (prevBtn) prevBtn.addEventListener('click', function () { if (currentPage > 1) { currentPage--; render(); } });
    if (nextBtn) nextBtn.addEventListener('click', function () { if (currentPage < totalPages) { currentPage++; render(); } });

    render();
})();
</script>

<?php require __DIR__ . '/includes/layout_end.php'; ?>
