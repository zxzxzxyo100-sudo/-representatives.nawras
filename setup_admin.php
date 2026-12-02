<?php
// أداة لمرة واحدة لإنشاء أو إعادة تعيين حساب الدخول للداشبورد.
// افتح هذا الملف من المتصفح (مثال: https://yourdomain.com/setup_admin.php)
// أنشئ الحساب، ثم احذف هذا الملف فوراً من السيرفر — لا تتركه بعد الانتهاء.

require_once __DIR__ . '/includes/db.php';

$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = (string) ($_POST['password'] ?? '');

    if ($username === '' || mb_strlen($password) < 8) {
        $message = 'اسم المستخدم مطلوب، وكلمة المرور يجب ألا تقل عن 8 أحرف';
        $messageType = 'error';
    } else {
        try {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $pdo = get_db();
            $stmt = $pdo->prepare(
                'INSERT INTO admins (username, password_hash) VALUES (:u, :h)
                 ON DUPLICATE KEY UPDATE password_hash = VALUES(password_hash)'
            );
            $stmt->execute([':u' => $username, ':h' => $hash]);

            $message = 'تم إنشاء/تحديث الحساب بنجاح. يمكنك الآن تسجيل الدخول من login.php — لا تنسَ حذف setup_admin.php الآن';
            $messageType = 'success';
        } catch (Throwable $e) {
            $message = 'حدث خطأ أثناء الحفظ. تأكد من تنفيذ db/schema.sql وصحة بيانات قاعدة البيانات في config.php';
            $messageType = 'error';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>إعداد حساب الدخول — captain</title>
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="auth-wrap">
    <div class="auth-card">
        <img src="assets/img/logo.png" alt="" width="52" height="52" class="auth-brand">
        <h1>إنشاء حساب الدخول</h1>
        <p class="sub">أداة لمرة واحدة — احذف هذا الملف بعد الاستخدام</p>

        <?php if ($message): ?>
            <div class="alert <?= $messageType === 'success' ? 'success' : 'error' ?>">
                <?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>

        <form method="post" novalidate>
            <div class="field">
                <label for="username">اسم المستخدم</label>
                <input type="text" id="username" name="username" required autofocus>
            </div>
            <div class="field">
                <label for="password">كلمة المرور (8 أحرف على الأقل)</label>
                <input type="password" id="password" name="password" required minlength="8">
            </div>
            <button type="submit" class="btn">إنشاء / تحديث الحساب</button>
        </form>
    </div>
</div>
</body>
</html>
