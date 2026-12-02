<?php
// نقطة نهاية AJAX لإضافة مندوب "حضور مباشر" (Walk-in) يدوياً من اللوحة.
// يُدخَل مباشرةً عند مرحلة "يريدون العمل" (wants_work = 1, تم التواصل = 1، المصدر = walkin)،
// فإن أُدخِل كود المندوب اختيارياً يُنقل فوراً إلى "المناديب النشطة".

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/helpers.php';

header('Content-Type: application/json; charset=utf-8');

if (!is_logged_in()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'الجلسة منتهية، الرجاء تسجيل الدخول مجدداً'], JSON_UNESCAPED_UNICODE);
    exit;
}

if (!can_manage_status()) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'ليست لديك صلاحية تنفيذ هذا الإجراء — هذه الميزة مخصصة لحسابات "مدير" أو "محرر"'], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'طريقة الطلب غير مسموحة'], JSON_UNESCAPED_UNICODE);
    exit;
}

if (!csrf_check()) {
    http_response_code(419);
    echo json_encode(['success' => false, 'message' => 'انتهت صلاحية الجلسة، أعد تحميل الصفحة وحاول مجدداً'], JSON_UNESCAPED_UNICODE);
    exit;
}

$fullName     = trim((string) ($_POST['full_name'] ?? ''));
$phone        = trim((string) ($_POST['phone'] ?? ''));
$city         = trim((string) ($_POST['city'] ?? ''));
$transport    = trim((string) ($_POST['has_transport'] ?? ''));
$areas        = trim((string) ($_POST['known_areas'] ?? ''));
$experience   = trim((string) ($_POST['delivery_experience'] ?? ''));
$smartphone   = trim((string) ($_POST['has_smartphone'] ?? ''));
$delegateCode = trim((string) ($_POST['delegate_code'] ?? ''));

// المحرر المقيّد بمدينة لا يستطيع الإضافة لمدينة أخرى — نفرض مدينته
$forcedCity = admin_city_filter();
if ($forcedCity !== null) {
    $city = $forcedCity;
}

if ($fullName === '') {
    echo json_encode(['success' => false, 'message' => 'الاسم الثلاثي مطلوب'], JSON_UNESCAPED_UNICODE);
    exit;
}
if ($phone === '') {
    echo json_encode(['success' => false, 'message' => 'رقم الهاتف مطلوب'], JSON_UNESCAPED_UNICODE);
    exit;
}
if ($city === '') {
    echo json_encode(['success' => false, 'message' => 'المدينة مطلوبة'], JSON_UNESCAPED_UNICODE);
    exit;
}
if (mb_strlen($delegateCode) > 50) {
    echo json_encode(['success' => false, 'message' => 'كود المندوب طويل جداً (الحد الأقصى 50 حرفاً)'], JSON_UNESCAPED_UNICODE);
    exit;
}

$now          = date('Y/m/d H:i:s');
$nowTs        = date('Y-m-d H:i:s');
$hasCode      = $delegateCode !== '';
$delegateSave = $hasCode ? $delegateCode : null;
$startedAt    = $hasCode ? $nowTs : null;

// row_hash فريد لكل تسجيل يدوي (لا يرتبط بصف في الشيت)
$rowHash = hash('sha256', 'walkin|' . $phone . '|' . $fullName . '|' . bin2hex(random_bytes(8)));

$pdo = get_db();

$stmt = $pdo->prepare(
    'INSERT INTO applicants
        (city, source, submitted_at, full_name, phone, has_transport, known_areas, delivery_experience,
         has_smartphone, is_contacted, wants_work, delegate_code, called_at, started_working_at, row_hash)
     VALUES
        (:city, :source, :submitted_at, :full_name, :phone, :has_transport, :known_areas, :delivery_experience,
         :has_smartphone, 1, 1, :delegate_code, :called_at, :started_working_at, :row_hash)'
);
$stmt->execute([
    ':city'                => $city,
    ':source'              => 'walkin',
    ':submitted_at'        => $now,
    ':full_name'           => $fullName,
    ':phone'               => $phone,
    ':has_transport'       => $transport,
    ':known_areas'         => $areas,
    ':delivery_experience' => $experience,
    ':has_smartphone'      => $smartphone,
    ':delegate_code'       => $delegateSave,
    ':called_at'           => $nowTs,
    ':started_working_at'  => $startedAt,
    ':row_hash'            => $rowHash,
]);

$id = (int) $pdo->lastInsertId();

log_activity($pdo, $id, 'تسجيل حضور مباشر', 'تمت إضافته يدوياً — المدينة: ' . $city);

if ($hasCode) {
    log_activity($pdo, $id, 'تعيين كمندوب', 'كود المندوب: ' . $delegateCode);
    $message = 'تمت الإضافة — تم نقل المندوب مباشرةً إلى "المناديب النشطة"';
} else {
    $message = 'تمت الإضافة — تم نقل المتقدم إلى قائمة "يريدون العمل"';
}

echo json_encode([
    'success'  => true,
    'message'  => $message,
    'id'       => $id,
    'has_code' => $hasCode,
], JSON_UNESCAPED_UNICODE);
