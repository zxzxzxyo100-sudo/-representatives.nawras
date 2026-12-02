<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/db.php';

header('Content-Type: application/json; charset=utf-8');

if (!is_logged_in()) {
    http_response_code(401);
    echo json_encode(['success' => false], JSON_UNESCAPED_UNICODE);
    exit;
}

$id = (int) ($_GET['id'] ?? 0);
if ($id <= 0) {
    echo json_encode(['success' => false, 'message' => 'طلب غير صالح'], JSON_UNESCAPED_UNICODE);
    exit;
}

$pdo  = get_db();
$stmt = $pdo->prepare(
    'SELECT action, details, admin_name, created_at
       FROM activity_log
      WHERE applicant_id = ?
   ORDER BY created_at DESC
      LIMIT 100'
);
$stmt->execute([$id]);
$rows = $stmt->fetchAll();

echo json_encode(['success' => true, 'log' => $rows], JSON_UNESCAPED_UNICODE);
