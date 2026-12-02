<?php
// نقطة نهاية AJAX يستدعيها زر "تحديث البيانات" في الداشبورد.
// تجلب الصفوف الجديدة/المعدّلة من كل تبويب في Google Sheet عبر Sheets API
// وتُدرجها/تُحدّثها في جدول applicants (بدون تكرار، بالاعتماد على row_hash).

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/db.php';

header('Content-Type: application/json; charset=utf-8');

if (!is_logged_in()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'الجلسة منتهية، الرجاء تسجيل الدخول مجدداً'], JSON_UNESCAPED_UNICODE);
    exit;
}

if (!is_admin_role()) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'ليست لديك صلاحية تنفيذ المزامنة — هذه الميزة مخصصة لحسابات "مدير"'], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'طريقة الطلب غير مسموحة'], JSON_UNESCAPED_UNICODE);
    exit;
}

/**
 * يجلب القيم من تبويب معيّن في الشيت عبر Google Sheets API (REST + مفتاح API).
 * يتطلب أن يكون الشيت مشاركاً كـ "أي شخص لديه الرابط: قارئ" حتى يعمل مفتاح الـ API.
 */
function fetch_sheet_values(string $tabName, string $range, ?string $spreadsheetId = null): array
{
    $spreadsheetId = $spreadsheetId ?: SPREADSHEET_ID;
    $encodedRange = rawurlencode($tabName . '!' . $range);
    $url = 'https://sheets.googleapis.com/v4/spreadsheets/' . $spreadsheetId
         . '/values/' . $encodedRange
         . '?key=' . rawurlencode(GOOGLE_API_KEY)
         . '&majorDimension=ROWS&valueRenderOption=FORMATTED_VALUE';

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 30,
        CURLOPT_SSL_VERIFYPEER => true,
    ]);
    $body = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);

    if ($body === false) {
        throw new RuntimeException("فشل الاتصال بـ Google Sheets API: $curlError");
    }

    $decoded = json_decode($body, true);

    if ($httpCode !== 200) {
        $apiMsg = $decoded['error']['message'] ?? "HTTP $httpCode";
        throw new RuntimeException("Google Sheets API ($tabName): $apiMsg");
    }

    return $decoded['values'] ?? [];
}

$pdo = get_db();
$totalUpserted = 0;
$cityResults = [];
$errors = [];

$upsertStmt = $pdo->prepare(
    'INSERT INTO applicants
        (city, submitted_at, full_name, phone, has_transport, known_areas, delivery_experience, has_smartphone, row_hash)
     VALUES
        (:city, :submitted_at, :full_name, :phone, :has_transport, :known_areas, :delivery_experience, :has_smartphone, :row_hash)
     ON DUPLICATE KEY UPDATE
        submitted_at        = VALUES(submitted_at),
        full_name           = VALUES(full_name),
        phone               = VALUES(phone),
        has_transport       = VALUES(has_transport),
        known_areas         = VALUES(known_areas),
        delivery_experience = VALUES(delivery_experience),
        has_smartphone      = VALUES(has_smartphone),
        synced_at           = CURRENT_TIMESTAMP'
);

foreach (SHEET_TABS as $city => $cityValue) {
    // توحيد القيمة إلى قائمة مصادر: كل مصدر = ['tab' => ..., 'spreadsheet_id' => ... أو null]
    $sources = [];
    foreach ((is_array($cityValue) ? $cityValue : [$cityValue]) as $source) {
        if (is_array($source)) {
            $sources[] = [
                'tab'            => (string) ($source['tab'] ?? ''),
                'spreadsheet_id' => $source['spreadsheet_id'] ?? null,
            ];
        } else {
            $sources[] = ['tab' => (string) $source, 'spreadsheet_id' => null];
        }
    }

    $cityCount = 0;

    foreach ($sources as $source) {
        try {
            $rows = fetch_sheet_values($source['tab'], SHEET_RANGE, $source['spreadsheet_id']);
        } catch (Throwable $e) {
            $errors[] = $e->getMessage();
            continue;
        }

        foreach ($rows as $row) {
            $row = array_pad($row, 7, '');
            [$timestamp, $name, $phone, $transport, $areas, $experience, $smartphone] = array_map('strval', $row);

            if (trim($timestamp) === '' && trim($name) === '' && trim($phone) === '') {
                continue; // صف فارغ
            }

            $hash = hash('sha256', $city . '|' . $timestamp . '|' . $phone . '|' . $name);

            $upsertStmt->execute([
                ':city'                => $city,
                ':submitted_at'        => $timestamp,
                ':full_name'           => $name,
                ':phone'               => $phone,
                ':has_transport'       => $transport,
                ':known_areas'         => $areas,
                ':delivery_experience' => $experience,
                ':has_smartphone'      => $smartphone,
                ':row_hash'            => $hash,
            ]);

            $cityCount++;
            $totalUpserted++;
        }
    }

    $cityResults[$city] = $cityCount;
}

$status = empty($errors) ? 'success' : (($totalUpserted > 0) ? 'partial' : 'error');

$pdo->prepare('INSERT INTO sync_log (rows_synced, status, message) VALUES (:rows, :status, :message)')
    ->execute([
        ':rows'    => $totalUpserted,
        ':status'  => $status,
        ':message' => empty($errors) ? 'تمت المزامنة بنجاح' : implode(' | ', $errors),
    ]);

echo json_encode([
    'success'   => $status !== 'error',
    'synced'    => $totalUpserted,
    'per_city'  => $cityResults,
    'errors'    => $errors,
    'synced_at' => date('Y-m-d H:i:s'),
], JSON_UNESCAPED_UNICODE);
