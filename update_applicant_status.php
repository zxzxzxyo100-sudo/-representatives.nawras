<?php
// نقطة نهاية AJAX يستدعيها مربع حوار "تحديث حالة التواصل" في صفحة المتقدمين.
// تحفظ "هل تم التواصل"، "هل يريد العمل"، و"كود المندوب".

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

$id           = (int) ($_POST['id'] ?? 0);
$isContacted  = (($_POST['is_contacted'] ?? '') === '1') ? 1 : 0;
$delegateCode = trim((string) ($_POST['delegate_code'] ?? ''));

// wants_work مُرسَل فقط من صفحة المتقدمين (ليس من صفحة المناديب)
$wantsWorkSent = array_key_exists('wants_work', $_POST);
$wantsWorkRaw  = $wantsWorkSent ? (string) $_POST['wants_work'] : null;
$wantsWork     = ($wantsWorkRaw === '1') ? 1 : (($wantsWorkRaw === '0') ? 0 : null);

if ($id <= 0) {
    echo json_encode(['success' => false, 'message' => 'طلب غير صالح'], JSON_UNESCAPED_UNICODE);
    exit;
}

if (mb_strlen($delegateCode) > 50) {
    echo json_encode(['success' => false, 'message' => 'كود المندوب طويل جداً (الحد الأقصى 50 حرفاً)'], JSON_UNESCAPED_UNICODE);
    exit;
}

// التحقق من الحقول المطلوبة عند التواصل (من صفحة المتقدمين فقط)
// ملاحظة: عند اختيار "يريد العمل" لم يعد كود المندوب مطلوباً هنا — يُنقل المتقدم إلى
// قائمة "يريدون العمل"، ويُدخَل الكود لاحقاً عبر زر "مباشرة العمل".
if ($wantsWorkSent && $isContacted === 1) {
    if ($wantsWork === null) {
        echo json_encode(['success' => false, 'message' => 'الرجاء تحديد ما إذا كان يريد العمل أم لا'], JSON_UNESCAPED_UNICODE);
        exit;
    }
}

// مسار "مباشرة العمل" (من صفحة "يريدون العمل"): كود المندوب إجباري
$startWorking = (($_POST['start_working'] ?? '') === '1');
if ($startWorking && $delegateCode === '') {
    echo json_encode(['success' => false, 'message' => 'كود المندوب مطلوب لمباشرة العمل'], JSON_UNESCAPED_UNICODE);
    exit;
}

$pdo = get_db();

$stmt = $pdo->prepare('SELECT id, delegate_code, called_at, started_working_at FROM applicants WHERE id = ?');
$stmt->execute([$id]);
$current = $stmt->fetch();

if (!$current) {
    echo json_encode(['success' => false, 'message' => 'المتقدم غير موجود'], JSON_UNESCAPED_UNICODE);
    exit;
}

$wasActive = $current['delegate_code'] !== null && $current['delegate_code'] !== '';

// تحديد كود المندوب بناءً على wants_work
if ($wantsWorkSent) {
    $delegateCodeToSave = ($isContacted === 1 && $wantsWork === 1 && $delegateCode !== '') ? $delegateCode : null;
} else {
    // صفحة المناديب: نفس المنطق القديم
    $delegateCodeToSave = ($isContacted === 1 && $delegateCode !== '') ? $delegateCode : null;
}
$isActiveNow = $delegateCodeToSave !== null;

$calledAt = $current['called_at'];
if ($isContacted === 1 && $calledAt === null) {
    $calledAt = date('Y-m-d H:i:s');
}

$startedAt = $current['started_working_at'];
if ($delegateCodeToSave !== null) {
    if ($startedAt === null) {
        $startedAt = date('Y-m-d H:i:s');
    }
} else {
    $startedAt = null;
}

if ($wantsWorkSent) {
    $update = $pdo->prepare(
        'UPDATE applicants
            SET is_contacted = :is_contacted,
                wants_work = :wants_work,
                delegate_code = :delegate_code,
                called_at = :called_at,
                started_working_at = :started_working_at
          WHERE id = :id'
    );
    $update->execute([
        ':is_contacted'       => $isContacted,
        ':wants_work'         => $wantsWork,
        ':delegate_code'      => $delegateCodeToSave,
        ':called_at'          => $calledAt,
        ':started_working_at' => $startedAt,
        ':id'                 => $id,
    ]);
} else {
    $update = $pdo->prepare(
        'UPDATE applicants
            SET is_contacted = :is_contacted,
                delegate_code = :delegate_code,
                called_at = :called_at,
                started_working_at = :started_working_at
          WHERE id = :id'
    );
    $update->execute([
        ':is_contacted'       => $isContacted,
        ':delegate_code'      => $delegateCodeToSave,
        ':called_at'          => $calledAt,
        ':started_working_at' => $startedAt,
        ':id'                 => $id,
    ]);
}

if ($wantsWorkSent && $isContacted === 1 && $wantsWork === 0) {
    $message = 'تم الحفظ — تم نقل المتقدم إلى قائمة "لا يريدون العمل"';
    log_activity($pdo, $id, 'لا يريد العمل', 'أفاد المتقدم بعدم رغبته في العمل');
} elseif ($isActiveNow && !$wasActive) {
    $message = 'تم الحفظ — تم نقل المندوب إلى قائمة "المناديب النشطة"';
    log_activity($pdo, $id, 'تعيين كمندوب', 'كود المندوب: ' . $delegateCodeToSave);
} elseif ($isActiveNow && $wasActive) {
    $message = 'تم حفظ التعديلات بنجاح';
    log_activity($pdo, $id, 'تحديث بيانات المندوب', 'كود المندوب: ' . $delegateCodeToSave);
} elseif (!$isActiveNow && $wasActive) {
    $message = 'تم إرجاع هذا الشخص إلى قائمة "المتقدمين"';
    log_activity($pdo, $id, 'إرجاع إلى قائمة المتقدمين', 'تم إلغاء كود المندوب');
} else {
    $message = 'تم حفظ حالة التواصل بنجاح';
    log_activity($pdo, $id, 'تحديث حالة التواصل', $isContacted ? 'تم التواصل' : 'لم يتم التواصل');
}

echo json_encode([
    'success'    => true,
    'message'    => $message,
    'is_active'  => $isActiveNow,
    'was_active' => $wasActive,
], JSON_UNESCAPED_UNICODE);
