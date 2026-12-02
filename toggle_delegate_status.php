<?php
// نقطة نهاية AJAX لأزرار "إيقاف عن العمل / إعادة التفعيل" في صفحة المناديب.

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
    echo json_encode(['success' => false, 'message' => 'ليست لديك صلاحية تنفيذ هذا الإجراء'], JSON_UNESCAPED_UNICODE);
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

$id         = (int) ($_POST['id'] ?? 0);
$action     = (string) ($_POST['action'] ?? '');
$stopReason = trim((string) ($_POST['stop_reason'] ?? ''));

if ($id <= 0 || !in_array($action, ['stop', 'resume'], true)) {
    echo json_encode(['success' => false, 'message' => 'طلب غير صالح'], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($action === 'stop' && $stopReason === '') {
    echo json_encode(['success' => false, 'message' => 'سبب الإيقاف مطلوب'], JSON_UNESCAPED_UNICODE);
    exit;
}

$pdo = get_db();

$stmt = $pdo->prepare('SELECT id, delegate_code, stopped_working_at FROM applicants WHERE id = ?');
$stmt->execute([$id]);
$current = $stmt->fetch();

if (!$current) {
    echo json_encode(['success' => false, 'message' => 'المندوب غير موجود'], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($current['delegate_code'] === null || $current['delegate_code'] === '') {
    echo json_encode(['success' => false, 'message' => 'هذا الشخص ليس من المناديب النشطين'], JSON_UNESCAPED_UNICODE);
    exit;
}

$isStopped = $current['stopped_working_at'] !== null;

if ($action === 'stop') {
    if (!$isStopped) {
        $pdo->prepare('UPDATE applicants SET stopped_working_at = NOW(), stop_reason = ? WHERE id = ?')
            ->execute([$stopReason, $id]);
        log_activity($pdo, $id, 'إيقاف عن العمل', 'السبب: ' . $stopReason);
    }
    $message    = 'تم إيقاف المندوب عن العمل';
    $stoppedNow = true;
} else {
    if ($isStopped) {
        $pdo->prepare('UPDATE applicants SET stopped_working_at = NULL, stop_reason = NULL WHERE id = ?')
            ->execute([$id]);
        log_activity($pdo, $id, 'إعادة تفعيل المندوب', null);
    }
    $message    = 'تمت إعادة تفعيل المندوب بنجاح';
    $stoppedNow = false;
}

echo json_encode([
    'success' => true,
    'message' => $message,
    'stopped' => $stoppedNow,
], JSON_UNESCAPED_UNICODE);
