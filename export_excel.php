<?php
// تصدير البيانات إلى ملف يفتحه Excel مباشرة (بدون أي مكتبات خارجية).
// يدعم فلترة حسب المدينة عبر ?city=اسم_المدينة وحسب المصدر عبر ?source=online|walkin
// (يُمرَّران تلقائياً من فلتر الداشبورد).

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

$sourceTag = $source !== '' ? ($source === 'walkin' ? 'walkin_' : 'online_') : '';
$filename  = 'applicants_' . $sourceTag . ($city !== '' ? $city . '_' : '') . date('Y-m-d') . '.xls';

header('Content-Type: application/vnd.ms-excel; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Pragma: no-cache');
header('Expires: 0');

// BOM حتى يتعرف Excel على ترميز UTF-8 ويعرض العربية بشكل صحيح
echo "\xEF\xBB\xBF";
?>
<table border="1" dir="rtl">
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
    <td><?= htmlspecialchars($r['submitted_at'], ENT_QUOTES, 'UTF-8') ?></td>
    <td><?= htmlspecialchars($r['full_name'], ENT_QUOTES, 'UTF-8') ?></td>
    <td><?= htmlspecialchars($r['phone'], ENT_QUOTES, 'UTF-8') ?></td>
    <td><?= htmlspecialchars($r['has_transport'], ENT_QUOTES, 'UTF-8') ?></td>
    <td><?= htmlspecialchars($r['known_areas'], ENT_QUOTES, 'UTF-8') ?></td>
    <td><?= htmlspecialchars($r['delivery_experience'], ENT_QUOTES, 'UTF-8') ?></td>
    <td><?= htmlspecialchars($r['has_smartphone'], ENT_QUOTES, 'UTF-8') ?></td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
