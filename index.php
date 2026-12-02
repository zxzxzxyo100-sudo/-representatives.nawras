<?php
require_once __DIR__ . '/includes/auth.php';
require_login();
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/helpers.php';

$pdo = get_db();

$rows = $pdo->query(
    'SELECT city, source, has_transport, delivery_experience, has_smartphone FROM applicants'
)->fetchAll();

$total = count($rows);

$cityCounts        = [];
$transportSignals  = ['نعم' => 0, 'لا' => 0, 'غير محدد' => 0];
$experienceSignals = ['نعم' => 0, 'لا' => 0, 'غير محدد' => 0];
$smartphoneSignals = ['نعم' => 0, 'لا' => 0, 'غير محدد' => 0];
$walkinCount       = 0;
$onlineCount       = 0;

foreach ($rows as $a) {
    $cityCounts[$a['city']] = ($cityCounts[$a['city']] ?? 0) + 1;
    $transportSignals[answer_signal($a['has_transport'])]++;
    $experienceSignals[answer_signal($a['delivery_experience'])]++;
    $smartphoneSignals[answer_signal($a['has_smartphone'])]++;
    if (($a['source'] ?? '') === 'walkin') { $walkinCount++; } else { $onlineCount++; }
}
arsort($cityCounts);

$lastSync = $pdo->query('SELECT synced_at, rows_synced, status FROM sync_log ORDER BY id DESC LIMIT 1')->fetch();

function pct(int $part, int $total): string
{
    return $total > 0 ? round($part / $total * 100) . '%' : '—';
}

$activePage  = 'home';
$docTitle    = 'الرئيسية — captain';
$extraHead   = '<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>';
$breadcrumbs = [['label' => 'الصفحة الرئيسية', 'url' => null]];
$pageTitle    = 'لوحة التحكم';
$pageSubtitle = 'نظرة عامة على المتقدمين';

require __DIR__ . '/includes/layout_start.php';
?>

<div class="mb-5 grid grid-cols-2 gap-3 sm:grid-cols-3 xl:grid-cols-5">
    <?php
    $stat = function (string $num, string $label) {
        echo '<div class="flex min-h-[120px] flex-col items-center justify-center rounded-2xl border border-gray-200 bg-white p-4 text-center shadow-sm dark:border-gray-800 dark:bg-gray-900">';
        echo '<div class="text-3xl font-extrabold text-brand" dir="ltr">' . $num . '</div>';
        echo '<div class="mt-2 text-xs font-semibold leading-snug text-gray-700 dark:text-gray-300">' . htmlspecialchars($label, ENT_QUOTES, 'UTF-8') . '</div>';
        echo '</div>';
    };
    $stat((string) $total, 'إجمالي المتقدمين');
    $stat((string) count($cityCounts), 'عدد المدن المغطّاة');
    $stat($smartphoneSignals['نعم'] . ' <span class="text-base">(' . pct($smartphoneSignals['نعم'], $total) . ')</span>', 'يملكون هاتفاً ذكياً مناسباً للعمل');
    $stat($transportSignals['نعم'] . ' <span class="text-base">(' . pct($transportSignals['نعم'], $total) . ')</span>', 'يملكون وسيلة نقل خاصة *');
    $stat($experienceSignals['نعم'] . ' <span class="text-base">(' . pct($experienceSignals['نعم'], $total) . ')</span>', 'لديهم خبرة توصيل سابقة *');
    $stat($onlineCount . ' <span class="text-base">(' . pct($onlineCount, $total) . ')</span>', 'تسجيل إلكتروني (عبر الاستبيان)');
    $stat($walkinCount . ' <span class="text-base">(' . pct($walkinCount, $total) . ')</span>', 'حضور مباشر (Walk-in)');
    ?>
</div>

<div class="mb-5 grid gap-4 lg:grid-cols-[280px_1fr]">
    <div class="flex min-h-[160px] flex-col items-center justify-center rounded-2xl border border-gray-200 bg-white p-6 text-center shadow-sm dark:border-gray-800 dark:bg-gray-900">
        <div class="text-3xl font-extrabold text-brand"><?= $total ?></div>
        <p class="mt-2 text-sm font-semibold text-gray-500">إجمالي السجلات النشطة</p>
    </div>
    <div class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-800 dark:bg-gray-900">
        <h3 class="text-base font-extrabold text-gray-900 dark:text-white">قائمة الاختصارات السريعة</h3>
        <p class="mt-1 text-sm text-gray-500">الوصول السريع لأهم العمليات</p>
        <div class="mt-4 flex flex-wrap gap-2">
            <?php
            $shortcuts = [
                ['applicants.php', 'المتقدمون'],
            ];
            if (is_admin_role()) {
                $shortcuts[] = ['applicants.php', '⟳ تحديث من الشيت'];
            }
            $shortcuts[] = ['export_excel.php', '⬇ تصدير Excel'];
            $shortcuts[] = ['print_view.php', '🖨 تصدير PDF'];
            $shortcuts[] = ['representatives.php', 'المناديب'];
            if (is_admin_role()) {
                $shortcuts[] = ['users.php', 'المستخدمون'];
            }
            foreach ($shortcuts as [$href, $label]):
            ?>
            <a href="<?= htmlspecialchars($href, ENT_QUOTES, 'UTF-8') ?>" <?= $href === 'print_view.php' ? 'target="_blank"' : '' ?>
               class="rounded-xl bg-gray-200/80 px-4 py-2.5 text-sm font-semibold text-gray-800 transition hover:bg-gray-300 dark:bg-gray-700 dark:text-gray-100 dark:hover:bg-gray-600">
                <?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?>
            </a>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<div class="grid gap-4 lg:grid-cols-3">
    <?php
    $charts = [
        ['chartCity', 'توزيع المتقدمين حسب المدينة'],
        ['chartSmartphone', 'امتلاك هاتف ذكي مناسب للعمل'],
        ['chartExperience', 'خبرة سابقة في التوصيل *'],
    ];
    foreach ($charts as [$id, $title]):
    ?>
    <div class="flex min-h-[320px] flex-col rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-800 dark:bg-gray-900">
        <h3 class="mb-4 text-sm font-extrabold text-gray-900 dark:text-white"><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></h3>
        <div class="flex flex-1 items-center justify-center"><canvas id="<?= $id ?>" class="max-h-56 w-full"></canvas></div>
    </div>
    <?php endforeach; ?>
</div>

<p class="mt-5 text-sm text-gray-500 dark:text-gray-400">
    <?php if ($lastSync): ?>
        آخر مزامنة: <?= htmlspecialchars($lastSync['synced_at'], ENT_QUOTES, 'UTF-8') ?> — <?= (int) $lastSync['rows_synced'] ?> صف —
    <?php endif; ?>
    <a href="applicants.php" class="font-bold text-brand hover:underline">عرض كل المتقدمين والبحث والتصدير ←</a>
</p>

<p class="mt-3 text-center text-xs text-gray-500 dark:text-gray-400">
    * المؤشرات الخاصة بـ "وسيلة النقل" و"خبرة التوصيل" تقديرية ومبنية على نص الإجابة الحرة في الاستبيان.
</p>

<script>
window.DASHBOARD_DATA = {
    cityLabels:   <?= json_encode(array_keys($cityCounts), JSON_UNESCAPED_UNICODE) ?>,
    cityCounts:   <?= json_encode(array_values($cityCounts), JSON_UNESCAPED_UNICODE) ?>,
    signalLabels: <?= json_encode(array_keys($smartphoneSignals), JSON_UNESCAPED_UNICODE) ?>,
    smartphone:   <?= json_encode(array_values($smartphoneSignals), JSON_UNESCAPED_UNICODE) ?>,
    experience:   <?= json_encode(array_values($experienceSignals), JSON_UNESCAPED_UNICODE) ?>
};
</script>

<?php require __DIR__ . '/includes/layout_end.php'; ?>
