<?php
// دوال مساعدة لقراءة إجابات الاستبيان النصية الحرة وتحويلها لمؤشرات بسيطة (نعم/لا/غير محدد)
// هذه الدوال تقديرية لأن الإجابات مكتوبة بحرّية من المتقدمين، ويمكن تعديل الكلمات أدناه لاحقاً

function answer_signal(?string $value): string
{
    $v = trim((string) $value);

    if ($v === '' || $v === '.' || $v === '..' || $v === '-') {
        return 'غير محدد';
    }

    // إجابات سلبية شائعة
    $negatives = ['لا', 'لا.', 'لا يوجد', 'لا أملك', 'لا أمتلك', 'كلا', 'لا توجد'];
    foreach ($negatives as $neg) {
        if (mb_strtolower($v) === mb_strtolower($neg)) {
            return 'لا';
        }
    }

    // إجابات إيجابية صريحة
    if (mb_strpos($v, 'نعم') !== false) {
        return 'نعم';
    }

    // أي نص آخر غير فارغ يُعتبر إجابة إيجابية ضمنية (مثلاً ذكر نوع السيارة أو اسم المنطقة)
    return 'نعم';
}

// مسمّى مصدر التسجيل بالعربية ('walkin' = حضور مباشر، غير ذلك = تسجيل إلكتروني عبر الاستبيان)
function source_label(?string $source): string
{
    return ($source === 'walkin') ? 'حضور مباشر' : 'تسجيل إلكتروني';
}

// شارة ملوّنة لمصدر التسجيل (HTML ثابت بلا مدخلات مستخدم)
function source_badge(?string $source): string
{
    $isWalkin = ($source === 'walkin');
    $cls = $isWalkin
        ? 'bg-green-100 text-green-700 dark:bg-green-950/30 dark:text-green-400'
        : 'bg-blue-100 text-blue-700 dark:bg-blue-950/30 dark:text-blue-300';
    return '<span class="inline-block whitespace-nowrap rounded-full px-2.5 py-0.5 text-xs font-bold ' . $cls . '">'
        . source_label($source) . '</span>';
}

function log_activity(PDO $pdo, int $applicantId, string $action, ?string $details = null): void
{
    $adminId   = $_SESSION['admin_id']   ?? null;
    $adminName = $_SESSION['admin_username'] ?? 'نظام';
    $pdo->prepare(
        'INSERT INTO activity_log (applicant_id, admin_id, admin_name, action, details) VALUES (?, ?, ?, ?, ?)'
    )->execute([$applicantId, $adminId, $adminName, $action, $details]);
}

function format_date_arabic(?string $raw): string
{
    $raw = trim((string) $raw);
    return $raw === '' ? '—' : $raw;
}

// يستخرج تاريخ "YYYY-MM-DD" من الطابع الزمني الخام (لمقارنته بفلتر التاريخ من/إلى في الواجهة).
// الطابع الزمني قد يأتي بصيغ مختلفة من Google Forms، مثل:
//   "10:21:52 م 2026/05/20"  (الوقت أولاً ثم YYYY/MM/DD)
//   "2026/05/20 10:21:52"    (YYYY/MM/DD أولاً)
//   "20/05/2026 10:21"       (DD/MM/YYYY)
// لذلك نبحث عن نمط التاريخ في أي موضع داخل النص (بدون تثبيت البداية).
function applicant_date_key(?string $raw): string
{
    $raw = trim((string) $raw);
    if ($raw === '') {
        return '';
    }
    // صيغة YYYY/MM/DD أو YYYY-MM-DD في أي موضع
    if (preg_match('/(\d{4})[\/\-](\d{1,2})[\/\-](\d{1,2})/', $raw, $m)) {
        return sprintf('%04d-%02d-%02d', (int) $m[1], (int) $m[2], (int) $m[3]);
    }
    // صيغة DD/MM/YYYY أو DD-MM-YYYY في أي موضع
    if (preg_match('/(\d{1,2})[\/\-](\d{1,2})[\/\-](\d{4})/', $raw, $m)) {
        return sprintf('%04d-%02d-%02d', (int) $m[3], (int) $m[2], (int) $m[1]);
    }
    return '';
}
