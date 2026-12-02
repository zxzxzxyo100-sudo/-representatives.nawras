<?php
require_once __DIR__ . '/includes/auth.php';
require_login();
require_once __DIR__ . '/includes/db.php';

$pdo     = get_db();
$token   = csrf_token();
$message = '';
$msgType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check()) {
        $message = 'انتهت صلاحية الجلسة، أعد تحميل الصفحة وحاول مجدداً';
        $msgType = 'error';
    } else {
        $currentPass = (string) ($_POST['current_password'] ?? '');
        $newPass     = (string) ($_POST['new_password'] ?? '');
        $confirmPass = (string) ($_POST['confirm_password'] ?? '');

        $stmt = $pdo->prepare('SELECT password_hash FROM admins WHERE id = ?');
        $stmt->execute([$_SESSION['admin_id']]);
        $admin = $stmt->fetch();

        if (!$admin || !password_verify($currentPass, $admin['password_hash'])) {
            $message = 'كلمة المرور الحالية غير صحيحة';
            $msgType = 'error';
        } elseif (mb_strlen($newPass) < 8) {
            $message = 'كلمة المرور الجديدة يجب ألا تقل عن 8 أحرف';
            $msgType = 'error';
        } elseif ($newPass !== $confirmPass) {
            $message = 'كلمة المرور الجديدة وتأكيدها غير متطابقين';
            $msgType = 'error';
        } else {
            $pdo->prepare('UPDATE admins SET password_hash = ? WHERE id = ?')
                ->execute([password_hash($newPass, PASSWORD_DEFAULT), $_SESSION['admin_id']]);
            $message = 'تم تغيير كلمة المرور بنجاح';
            $msgType = 'success';
        }
    }
}

$activePage   = '';
$docTitle     = 'تغيير كلمة المرور — captain';
$breadcrumbs  = [
    ['label' => 'الصفحة الرئيسية', 'url' => 'index.php'],
    ['label' => 'تغيير كلمة المرور', 'url' => null],
];
$pageTitle    = 'تغيير كلمة المرور';
$pageSubtitle = current_admin_username();

require __DIR__ . '/includes/layout_start.php';
?>

<div class="mx-auto max-w-md">
    <?php if ($message): ?>
    <div class="mb-4 rounded-xl px-4 py-3 text-sm font-bold <?= $msgType === 'success' ? 'bg-green-50 text-green-700 dark:bg-green-950/30 dark:text-green-400' : 'bg-red-50 text-red-700 dark:bg-red-950/30 dark:text-red-400' ?>">
        <?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?>
    </div>
    <?php endif; ?>

    <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm dark:border-gray-800 dark:bg-gray-900">
        <div class="border-b border-gray-100 px-5 py-4 dark:border-gray-800">
            <h2 class="text-base font-extrabold text-gray-900 dark:text-white">تغيير كلمة المرور</h2>
            <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">أدخل كلمة مرورك الحالية ثم اختر كلمة مرور جديدة</p>
        </div>
        <form method="post" class="space-y-4 p-5">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($token, ENT_QUOTES, 'UTF-8') ?>">
            <div>
                <label class="mb-1.5 block text-sm font-semibold text-gray-600 dark:text-gray-300">كلمة المرور الحالية</label>
                <input type="password" name="current_password" required
                       class="w-full rounded-xl border border-gray-200 bg-gray-50 px-4 py-2.5 text-sm outline-none focus:border-brand focus:ring-2 focus:ring-blue-100 dark:border-gray-700 dark:bg-gray-800 dark:focus:ring-blue-900">
            </div>
            <div>
                <label class="mb-1.5 block text-sm font-semibold text-gray-600 dark:text-gray-300">كلمة المرور الجديدة</label>
                <input type="password" name="new_password" required minlength="8" placeholder="8 أحرف على الأقل"
                       class="w-full rounded-xl border border-gray-200 bg-gray-50 px-4 py-2.5 text-sm outline-none focus:border-brand focus:ring-2 focus:ring-blue-100 dark:border-gray-700 dark:bg-gray-800 dark:focus:ring-blue-900">
            </div>
            <div>
                <label class="mb-1.5 block text-sm font-semibold text-gray-600 dark:text-gray-300">تأكيد كلمة المرور الجديدة</label>
                <input type="password" name="confirm_password" required minlength="8"
                       class="w-full rounded-xl border border-gray-200 bg-gray-50 px-4 py-2.5 text-sm outline-none focus:border-brand focus:ring-2 focus:ring-blue-100 dark:border-gray-700 dark:bg-gray-800 dark:focus:ring-blue-900">
            </div>
            <div class="flex items-center gap-3 pt-1">
                <button type="submit"
                        class="rounded-xl bg-brand px-5 py-2.5 text-sm font-bold text-white transition hover:bg-brand-dark">
                    حفظ كلمة المرور
                </button>
                <a href="index.php"
                   class="rounded-xl border border-gray-200 px-4 py-2.5 text-sm font-bold text-gray-600 transition hover:border-brand hover:text-brand dark:border-gray-700 dark:text-gray-300">
                    إلغاء
                </a>
            </div>
        </form>
    </div>
</div>

<?php require __DIR__ . '/includes/layout_end.php'; ?>
