<?php
require_once __DIR__ . '/includes/auth.php';
require_admin_role();
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/config_loader.php';

$pdo = get_db();
$message = '';
$messageType = '';

function normalize_role(?string $role): string
{
    return in_array($role, ['admin', 'editor', 'viewer'], true) ? $role : 'viewer';
}

function admin_role_count(PDO $pdo, ?int $excludeId = null): int
{
    if ($excludeId !== null) {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM admins WHERE role = 'admin' AND id != ?");
        $stmt->execute([$excludeId]);

        return (int) $stmt->fetchColumn();
    }

    return (int) $pdo->query("SELECT COUNT(*) FROM admins WHERE role = 'admin'")->fetchColumn();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check()) {
        $message = 'انتهت صلاحية الجلسة، الرجاء إعادة تحميل الصفحة والمحاولة مجدداً';
        $messageType = 'error';
    } else {
        $action = $_POST['action'] ?? '';

        if ($action === 'create') {
            $username   = trim($_POST['username'] ?? '');
            $password   = (string) ($_POST['password'] ?? '');
            $role       = normalize_role($_POST['role'] ?? null);
            $city       = ($role === 'editor') ? trim($_POST['city'] ?? '') : null;
            $city       = ($city === '') ? null : $city;
            $showDebts  = ($_POST['show_debts'] ?? '1') === '1' ? 1 : 0;

            if ($username === '' || mb_strlen($username) > 50) {
                $message = 'اسم المستخدم مطلوب، وبحد أقصى 50 حرفاً';
                $messageType = 'error';
            } elseif (mb_strlen($password) < 8) {
                $message = 'كلمة المرور يجب ألا تقل عن 8 أحرف';
                $messageType = 'error';
            } else {
                try {
                    $stmt = $pdo->prepare('INSERT INTO admins (username, password_hash, role, city, show_debts) VALUES (?, ?, ?, ?, ?)');
                    $stmt->execute([$username, password_hash($password, PASSWORD_DEFAULT), $role, $city, $showDebts]);
                    $message = 'تم إنشاء حساب "' . $username . '" بنجاح';
                    $messageType = 'success';
                } catch (Throwable $e) {
                    $message = str_contains($e->getMessage(), 'Duplicate')
                        ? 'اسم المستخدم "' . $username . '" مستخدم مسبقاً، اختر اسماً آخر'
                        : 'تعذّر إنشاء الحساب، حاول مجدداً';
                    $messageType = 'error';
                }
            }
        } elseif ($action === 'update') {
            $id        = (int) ($_POST['id'] ?? 0);
            $username  = trim($_POST['username'] ?? '');
            $password  = (string) ($_POST['password'] ?? '');
            $role      = normalize_role($_POST['role'] ?? null);
            $city      = ($role === 'editor') ? trim($_POST['city'] ?? '') : null;
            $city      = ($city === '') ? null : $city;
            $showDebts = ($_POST['show_debts'] ?? '1') === '1' ? 1 : 0;

            $stmt = $pdo->prepare('SELECT id, role FROM admins WHERE id = ?');
            $stmt->execute([$id]);
            $target = $stmt->fetch();

            if (!$target) {
                $message = 'الحساب غير موجود';
                $messageType = 'error';
            } elseif ($username === '' || mb_strlen($username) > 50) {
                $message = 'اسم المستخدم مطلوب، وبحد أقصى 50 حرفاً';
                $messageType = 'error';
            } elseif ($password !== '' && mb_strlen($password) < 8) {
                $message = 'كلمة المرور الجديدة يجب ألا تقل عن 8 أحرف، أو اتركها فارغة للإبقاء على الحالية';
                $messageType = 'error';
            } elseif ($target['role'] === 'admin' && $role !== 'admin' && admin_role_count($pdo, $id) === 0) {
                $message = 'لا يمكن إنزال رتبة هذا الحساب — إنه آخر حساب "مدير" في النظام';
                $messageType = 'error';
            } else {
                try {
                    if ($password !== '') {
                        $stmt = $pdo->prepare('UPDATE admins SET username = ?, role = ?, city = ?, show_debts = ?, password_hash = ? WHERE id = ?');
                        $stmt->execute([$username, $role, $city, $showDebts, password_hash($password, PASSWORD_DEFAULT), $id]);
                    } else {
                        $stmt = $pdo->prepare('UPDATE admins SET username = ?, role = ?, city = ?, show_debts = ? WHERE id = ?');
                        $stmt->execute([$username, $role, $city, $showDebts, $id]);
                    }

                    if ($id === (int) ($_SESSION['admin_id'] ?? 0)) {
                        $_SESSION['admin_username']    = $username;
                        $_SESSION['admin_role']        = $role;
                        $_SESSION['admin_city']        = $city;
                        $_SESSION['admin_show_debts']  = $showDebts;
                    }

                    $message = 'تم حفظ تعديلات حساب "' . $username . '"';
                    $messageType = 'success';
                } catch (Throwable $e) {
                    $message = str_contains($e->getMessage(), 'Duplicate')
                        ? 'اسم المستخدم "' . $username . '" مستخدم مسبقاً، اختر اسماً آخر'
                        : 'تعذّر حفظ التعديلات، حاول مجدداً';
                    $messageType = 'error';
                }
            }
        } elseif ($action === 'delete') {
            $id = (int) ($_POST['id'] ?? 0);

            if ($id === (int) ($_SESSION['admin_id'] ?? 0)) {
                $message = 'لا يمكنك حذف الحساب الذي سجّلت الدخول به حالياً';
                $messageType = 'error';
            } else {
                $stmt = $pdo->prepare('SELECT id, username, role FROM admins WHERE id = ?');
                $stmt->execute([$id]);
                $target = $stmt->fetch();

                if (!$target) {
                    $message = 'الحساب غير موجود';
                    $messageType = 'error';
                } elseif ($target['role'] === 'admin' && admin_role_count($pdo, $id) === 0) {
                    $message = 'لا يمكن حذف آخر حساب "مدير" في النظام';
                    $messageType = 'error';
                } else {
                    $pdo->prepare('DELETE FROM admins WHERE id = ?')->execute([$id]);
                    $message = 'تم حذف حساب "' . $target['username'] . '"';
                    $messageType = 'success';
                }
            }
        }
    }
}

$users     = $pdo->query('SELECT id, username, role, city, show_debts, created_at FROM admins ORDER BY id ASC')->fetchAll();
$cities    = array_keys(SHEET_TABS);
$currentId = (int) ($_SESSION['admin_id'] ?? 0);
$token     = csrf_token();

$activePage  = 'users';
$docTitle    = 'المستخدمون — captain';
$breadcrumbs = [
    ['label' => 'الصفحة الرئيسية', 'url' => 'index.php'],
    ['label' => 'المستخدمون', 'url' => null],
];
$pageTitle    = 'إدارة المستخدمين';
$pageSubtitle = 'حسابات الدخول إلى لوحة التحكم وصلاحياتها';

require __DIR__ . '/includes/layout_start.php';
?>

<div class="space-y-4">
    <?php if ($message): ?>
    <div class="rounded-xl px-4 py-3 text-sm font-bold <?= $messageType === 'success' ? 'bg-green-50 text-green-700 dark:bg-green-950/30 dark:text-green-400' : 'bg-red-50 text-red-700 dark:bg-red-950/30 dark:text-red-400' ?>">
        <?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?>
    </div>
    <?php endif; ?>

    <!-- إضافة حساب جديد -->
    <details class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm dark:border-gray-800 dark:bg-gray-900">
        <summary class="flex cursor-pointer list-none items-center justify-between gap-3 px-5 py-4 [&::-webkit-details-marker]:hidden">
            <span class="text-base font-extrabold text-gray-900 dark:text-white">+ إضافة حساب دخول جديد</span>
            <span class="text-gray-400">⌄</span>
        </summary>
        <form method="post" class="grid gap-4 border-t border-gray-100 p-5 sm:grid-cols-3 dark:border-gray-800">
            <input type="hidden" name="action" value="create">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($token, ENT_QUOTES, 'UTF-8') ?>">
            <div>
                <label class="mb-1.5 block text-sm font-semibold text-gray-600 dark:text-gray-300">اسم المستخدم</label>
                <input type="text" name="username" required maxlength="50"
                       class="w-full rounded-xl border border-gray-200 bg-gray-50 px-4 py-2.5 text-sm outline-none focus:border-brand focus:ring-2 focus:ring-blue-100 dark:border-gray-700 dark:bg-gray-800 dark:focus:ring-blue-900">
            </div>
            <div>
                <label class="mb-1.5 block text-sm font-semibold text-gray-600 dark:text-gray-300">كلمة المرور</label>
                <input type="password" name="password" required minlength="8" placeholder="8 أحرف على الأقل"
                       class="w-full rounded-xl border border-gray-200 bg-gray-50 px-4 py-2.5 text-sm outline-none focus:border-brand focus:ring-2 focus:ring-blue-100 dark:border-gray-700 dark:bg-gray-800 dark:focus:ring-blue-900">
            </div>
            <div>
                <label class="mb-1.5 block text-sm font-semibold text-gray-600 dark:text-gray-300">الصلاحية</label>
                <select name="role" onchange="toggleCityField(this, 'create-city-wrap')"
                        class="w-full rounded-xl border border-gray-200 bg-gray-50 px-4 py-2.5 text-sm outline-none focus:border-brand dark:border-gray-700 dark:bg-gray-800">
                    <option value="admin">مدير — وصول كامل وإدارة المستخدمين</option>
                    <option value="editor">محرر — يحدّث حالة التواصل وبيانات المناديب</option>
                    <option value="viewer">مشاهد — عرض البيانات فقط</option>
                </select>
            </div>
            <div id="create-city-wrap" class="hidden sm:col-span-3">
                <label class="mb-1.5 block text-sm font-semibold text-gray-600 dark:text-gray-300">المدينة المخصصة للمحرر <span class="font-normal text-gray-400">(اختياري — إذا تُرك فارغاً يرى كل المدن)</span></label>
                <select name="city"
                        class="w-full rounded-xl border border-gray-200 bg-gray-50 px-4 py-2.5 text-sm outline-none focus:border-brand dark:border-gray-700 dark:bg-gray-800 sm:w-64">
                    <option value="">— كل المدن —</option>
                    <?php foreach ($cities as $c): ?>
                    <option value="<?= htmlspecialchars($c, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($c, ENT_QUOTES, 'UTF-8') ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="sm:col-span-3">
                <label class="mb-1.5 block text-sm font-semibold text-gray-600 dark:text-gray-300">عرض ديون المناديب</label>
                <div class="flex items-center gap-4">
                    <label class="flex cursor-pointer items-center gap-2 text-sm">
                        <input type="radio" name="show_debts" value="1" checked class="accent-brand"> نعم
                    </label>
                    <label class="flex cursor-pointer items-center gap-2 text-sm">
                        <input type="radio" name="show_debts" value="0" class="accent-brand"> لا
                    </label>
                </div>
            </div>
            <div class="sm:col-span-3">
                <button type="submit" class="rounded-xl bg-brand px-5 py-2.5 text-sm font-bold text-white transition hover:bg-brand-dark">إنشاء الحساب</button>
            </div>
        </form>
    </details>

    <!-- قائمة الحسابات -->
    <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm dark:border-gray-800 dark:bg-gray-900">
        <div class="border-b border-gray-100 px-5 py-4 dark:border-gray-800">
            <h2 class="text-base font-extrabold text-gray-900 dark:text-white">حسابات الدخول (<?= count($users) ?>)</h2>
            <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">اضغط على أي حساب لتعديل بياناته أو حذفه</p>
        </div>
        <div class="divide-y divide-gray-100 dark:divide-gray-800">
            <?php foreach ($users as $u): ?>
            <?php
                $isMe      = $u['id'] === $currentId;
                $userRole  = normalize_role($u['role']);
                $roleLabels = [
                    'admin'  => 'مدير',
                    'editor' => 'محرر',
                    'viewer' => 'مشاهد',
                ];
                $roleBadges = [
                    'admin'  => 'bg-blue-100 text-brand dark:bg-blue-950/40 dark:text-blue-300',
                    'editor' => 'bg-amber-100 text-amber-700 dark:bg-amber-950/30 dark:text-amber-400',
                    'viewer' => 'bg-gray-100 text-gray-600 dark:bg-gray-800 dark:text-gray-300',
                ];
                $roleLabel = $roleLabels[$userRole];
                $roleBadge = $roleBadges[$userRole];
            ?>
            <details class="group">
                <summary class="flex cursor-pointer list-none items-center justify-between gap-3 px-5 py-4 [&::-webkit-details-marker]:hidden hover:bg-gray-50 dark:hover:bg-gray-800/50">
                    <div class="flex min-w-0 items-center gap-3">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-brand text-sm font-bold text-white"><?= htmlspecialchars(mb_substr($u['username'], 0, 1), ENT_QUOTES, 'UTF-8') ?></span>
                        <div class="min-w-0">
                            <p class="truncate text-sm font-bold text-gray-900 dark:text-white">
                                <?= htmlspecialchars($u['username'], ENT_QUOTES, 'UTF-8') ?>
                                <?php if ($isMe): ?><span class="font-semibold text-brand">(أنت)</span><?php endif; ?>
                            </p>
                            <p class="truncate text-xs text-gray-500 dark:text-gray-400">أُنشئ في <?= htmlspecialchars($u['created_at'], ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                    </div>
                    <div class="flex shrink-0 items-center gap-3">
                        <span class="rounded-full px-3 py-1 text-xs font-bold <?= $roleBadge ?>"><?= $roleLabel ?></span>
                        <?php if ($userRole === 'editor' && !empty($u['city'])): ?>
                        <span class="rounded-full bg-teal-100 px-2 py-1 text-xs font-bold text-teal-700 dark:bg-teal-950/30 dark:text-teal-400"><?= htmlspecialchars($u['city'], ENT_QUOTES, 'UTF-8') ?></span>
                        <?php endif; ?>
                        <span class="text-gray-400 transition group-open:rotate-180">⌄</span>
                    </div>
                </summary>

                <div class="space-y-4 border-t border-gray-100 px-5 py-4 dark:border-gray-800">
                    <form method="post" class="grid gap-4 sm:grid-cols-3">
                        <input type="hidden" name="action" value="update">
                        <input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($token, ENT_QUOTES, 'UTF-8') ?>">
                        <div>
                            <label class="mb-1.5 block text-sm font-semibold text-gray-600 dark:text-gray-300">اسم المستخدم</label>
                            <input type="text" name="username" required maxlength="50" value="<?= htmlspecialchars($u['username'], ENT_QUOTES, 'UTF-8') ?>"
                                   class="w-full rounded-xl border border-gray-200 bg-gray-50 px-4 py-2.5 text-sm outline-none focus:border-brand focus:ring-2 focus:ring-blue-100 dark:border-gray-700 dark:bg-gray-800 dark:focus:ring-blue-900">
                        </div>
                        <div>
                            <label class="mb-1.5 block text-sm font-semibold text-gray-600 dark:text-gray-300">كلمة مرور جديدة (اختياري)</label>
                            <input type="password" name="password" minlength="8" placeholder="اتركها فارغة للإبقاء على الحالية"
                                   class="w-full rounded-xl border border-gray-200 bg-gray-50 px-4 py-2.5 text-sm outline-none focus:border-brand focus:ring-2 focus:ring-blue-100 dark:border-gray-700 dark:bg-gray-800 dark:focus:ring-blue-900">
                        </div>
                        <div>
                            <label class="mb-1.5 block text-sm font-semibold text-gray-600 dark:text-gray-300">الصلاحية</label>
                            <select name="role" onchange="toggleCityField(this, 'edit-city-wrap-<?= (int) $u['id'] ?>')"
                                    class="w-full rounded-xl border border-gray-200 bg-gray-50 px-4 py-2.5 text-sm outline-none focus:border-brand dark:border-gray-700 dark:bg-gray-800">
                                <option value="admin" <?= $userRole === 'admin' ? 'selected' : '' ?>>مدير — وصول كامل وإدارة المستخدمين</option>
                                <option value="editor" <?= $userRole === 'editor' ? 'selected' : '' ?>>محرر — يحدّث حالة التواصل وبيانات المناديب</option>
                                <option value="viewer" <?= $userRole === 'viewer' ? 'selected' : '' ?>>مشاهد — عرض البيانات فقط</option>
                            </select>
                        </div>
                        <div id="edit-city-wrap-<?= (int) $u['id'] ?>" class="sm:col-span-3 <?= $userRole !== 'editor' ? 'hidden' : '' ?>">
                            <label class="mb-1.5 block text-sm font-semibold text-gray-600 dark:text-gray-300">المدينة المخصصة <span class="font-normal text-gray-400">(اختياري — كل المدن إذا تُرك فارغاً)</span></label>
                            <select name="city"
                                    class="w-full rounded-xl border border-gray-200 bg-gray-50 px-4 py-2.5 text-sm outline-none focus:border-brand dark:border-gray-700 dark:bg-gray-800 sm:w-64">
                                <option value="">— كل المدن —</option>
                                <?php foreach ($cities as $c): ?>
                                <option value="<?= htmlspecialchars($c, ENT_QUOTES, 'UTF-8') ?>" <?= ($u['city'] ?? '') === $c ? 'selected' : '' ?>><?= htmlspecialchars($c, ENT_QUOTES, 'UTF-8') ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="sm:col-span-3">
                            <label class="mb-1.5 block text-sm font-semibold text-gray-600 dark:text-gray-300">عرض ديون المناديب</label>
                            <div class="flex items-center gap-4">
                                <label class="flex cursor-pointer items-center gap-2 text-sm">
                                    <input type="radio" name="show_debts" value="1" <?= ($u['show_debts'] ?? 1) == 1 ? 'checked' : '' ?> class="accent-brand"> نعم
                                </label>
                                <label class="flex cursor-pointer items-center gap-2 text-sm">
                                    <input type="radio" name="show_debts" value="0" <?= ($u['show_debts'] ?? 1) == 0 ? 'checked' : '' ?> class="accent-brand"> لا
                                </label>
                            </div>
                        </div>
                        <div class="sm:col-span-3">
                            <button type="submit" class="rounded-xl bg-brand px-5 py-2.5 text-sm font-bold text-white transition hover:bg-brand-dark">حفظ التعديلات</button>
                        </div>
                    </form>

                    <?php if (!$isMe): ?>
                    <form method="post" onsubmit="return confirm('هل أنت متأكد من حذف هذا الحساب؟ لا يمكن التراجع عن هذا الإجراء.');">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($token, ENT_QUOTES, 'UTF-8') ?>">
                        <button type="submit" class="rounded-xl border border-red-200 px-4 py-2 text-sm font-bold text-red-600 transition hover:bg-red-50 dark:border-red-900/50 dark:text-red-400 dark:hover:bg-red-950/30">حذف هذا الحساب</button>
                    </form>
                    <?php else: ?>
                    <p class="text-xs text-gray-500 dark:text-gray-400">لا يمكنك حذف الحساب الذي سجّلت الدخول به حالياً.</p>
                    <?php endif; ?>
                </div>
            </details>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="rounded-2xl border border-blue-100 bg-blue-50/60 p-5 text-sm leading-relaxed text-gray-700 dark:border-blue-950/40 dark:bg-blue-950/20 dark:text-gray-300">
        <p class="font-bold text-brand">عن الصلاحيات:</p>
        <ul class="mt-2 list-inside list-disc space-y-1">
            <li><span class="font-bold">مدير</span>: وصول كامل لكل صفحات اللوحة، يستطيع مزامنة البيانات من الشيت، وإدارة حسابات الدخول والصلاحيات.</li>
            <li><span class="font-bold">محرر</span>: يمكنه عرض الصفحات والتصدير، بالإضافة إلى تحديث "حالة التواصل" وكود المندوب وإيقاف/تفعيل المناديب — دون إمكانية مزامنة البيانات من الشيت أو إدارة حسابات الدخول.</li>
            <li><span class="font-bold">مشاهد</span>: يمكنه عرض الصفحات والبيانات والتصدير فقط، دون إمكانية تعديل أي شيء.</li>
        </ul>
    </div>
</div>

<script>
function toggleCityField(selectEl, wrapId) {
    var wrap = document.getElementById(wrapId);
    if (wrap) wrap.classList.toggle('hidden', selectEl.value !== 'editor');
}
</script>

<?php require __DIR__ . '/includes/layout_end.php'; ?>
