<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/db.php';

if (is_logged_in()) {
    header('Location: index.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = (string) ($_POST['password'] ?? '');

    try {
        $stmt = get_db()->prepare('SELECT id, username, password_hash, role, city, show_debts FROM admins WHERE username = ?');
        $stmt->execute([$username]);
        $admin = $stmt->fetch();

        if ($admin && password_verify($password, $admin['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['admin_id']       = $admin['id'];
            $_SESSION['admin_username'] = $admin['username'];
            $_SESSION['admin_role']     = $admin['role'] ?? 'admin';
            $_SESSION['admin_city']       = $admin['city']       ?? null;
            $_SESSION['admin_show_debts'] = (int)($admin['show_debts'] ?? 1);
            header('Location: index.php');
            exit;
        }

        $error = 'اسم المستخدم أو كلمة المرور غير صحيحة';
    } catch (Throwable $e) {
        $error = 'تعذّر الاتصال بقاعدة البيانات. تأكد من إعدادات config.php';
    }
}

$docTitle = 'تسجيل الدخول — captain';
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl" class="h-full">
<head>
<?php require __DIR__ . '/includes/head.php'; ?>
</head>
<body class="flex min-h-full items-center justify-center bg-gray-100 p-4 font-sans antialiased dark:bg-gray-950">
    <div class="w-full max-w-md rounded-2xl border border-gray-200 bg-white p-8 text-center shadow-lg dark:border-gray-800 dark:bg-gray-900">
        <img src="assets/img/logo.png" alt="" class="mx-auto mb-4 h-14 w-14 rounded-xl" width="56" height="56">
        <h1 class="text-2xl font-extrabold text-brand">captain</h1>
        <p class="mt-1 text-sm text-gray-500">سجّل الدخول للوصول إلى لوحة التحكم</p>

        <?php if ($error): ?>
            <div class="mt-5 rounded-xl bg-red-50 px-4 py-3 text-sm font-semibold text-red-700"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>

        <form method="post" class="mt-6 space-y-4 text-right" novalidate>
            <div>
                <label for="username" class="mb-1.5 block text-sm font-semibold text-gray-600">اسم المستخدم</label>
                <input type="text" id="username" name="username" required autofocus
                       value="<?= htmlspecialchars($_POST['username'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                       class="w-full rounded-xl border border-gray-200 bg-gray-50 px-4 py-3 text-sm outline-none focus:border-brand focus:ring-2 focus:ring-blue-100 dark:border-gray-700 dark:bg-gray-800">
            </div>
            <div>
                <label for="password" class="mb-1.5 block text-sm font-semibold text-gray-600">كلمة المرور</label>
                <input type="password" id="password" name="password" required
                       class="w-full rounded-xl border border-gray-200 bg-gray-50 px-4 py-3 text-sm outline-none focus:border-brand focus:ring-2 focus:ring-blue-100 dark:border-gray-700 dark:bg-gray-800">
            </div>
            <button type="submit" class="w-full rounded-xl bg-brand py-3 text-sm font-bold text-white transition hover:bg-brand-dark">دخول</button>
        </form>
    </div>
</body>
</html>
