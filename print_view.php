<?php
require_once __DIR__ . '/includes/auth.php';
require_login();
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/helpers.php';

$pdo    = get_db();
$city   = trim($_GET['city'] ?? '');
$source = trim($_GET['source'] ?? '');
if ($source !== 'online' && $source !== 'walkin') {
    $source = '';
}

$sql = 'SELECT city, source, submitted_at, full_name, phone, has_transport, known_areas, delivery_experience, has_smartphone
        FROM applicants';
$where  = [];
$params = [];
if ($city !== '') {
    $where[]         = 'city = :city';
    $params[':city'] = $city;
}
if ($source !== '') {
    $where[]           = 'source = :source';
    $params[':source'] = $source;
}
if ($where) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}
$sql .= ' ORDER BY city, id DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

$reportTitle = $city !== '' ? 'تقرير المتقدمين — مدينة ' . $city : 'تقرير المتقدمين — كل المدن';
if ($source !== '') {
    $reportTitle .= ' (' . source_label($source) . ')';
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= htmlspecialchars($reportTitle, ENT_QUOTES, 'UTF-8') ?></title>
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="print-page">
    <div class="print-toolbar">
        <button type="button" class="btn-sm primary" onclick="window.print()">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
            طباعة / حفظ كـ PDF
        </button>
    </div>

    <div class="print-header">
        <img src="assets/img/logo.png" alt="" width="44" height="44">
        <div>
            <h1><?= htmlspecialchars($reportTitle, ENT_QUOTES, 'UTF-8') ?></h1>
            <p>captain — لوحة تحكم المتقدمين</p>
        </div>
    </div>

    <p class="print-meta">تاريخ التقرير: <?= date('Y-m-d H:i') ?> — عدد السجلات: <?= count($rows) ?></p>

    <table class="print-table">
        <thead>
            <tr>
                <th>المدينة</th>
                <th>المصدر</th>
                <th>التاريخ</th>
                <th>الاسم الثلاثي</th>
                <th>رقم الهاتف</th>
                <th>وسيلة النقل</th>
                <th>المناطق المعروفة</th>
                <th>خبرة توصيل سابقة</th>
                <th>هاتف ذكي للعمل</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($rows as $r): ?>
            <tr>
                <td><?= htmlspecialchars($r['city'], ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars(source_label($r['source']), ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars(format_date_arabic($r['submitted_at']), ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars($r['full_name'], ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars($r['phone'], ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars($r['has_transport'], ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars($r['known_areas'], ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars($r['delivery_experience'], ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars(answer_signal($r['has_smartphone']), ENT_QUOTES, 'UTF-8') ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<script>
window.addEventListener('load', function () {
    setTimeout(function () { window.print(); }, 400);
});
</script>
</body>
</html>
