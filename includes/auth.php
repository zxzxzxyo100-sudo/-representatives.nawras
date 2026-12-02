<?php
require_once __DIR__ . '/config_loader.php';

if (session_status() === PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    session_start();
}

function is_logged_in(): bool
{
    return !empty($_SESSION['admin_id']);
}

function require_login(): void
{
    if (!is_logged_in()) {
        header('Location: login.php');
        exit;
    }
}

function current_admin_username(): string
{
    return $_SESSION['admin_username'] ?? '';
}

function current_admin_role(): string
{
    return $_SESSION['admin_role'] ?? 'admin';
}

function current_admin_city(): ?string
{
    return $_SESSION['admin_city'] ?? null;
}

// يُعيد المدينة المقيّد بها المحرر، أو null إذا لا يوجد قيد (مدير أو محرر بلا مدينة)
function can_view_debts(): bool
{
    return (bool) ($_SESSION['admin_show_debts'] ?? true);
}

function admin_city_filter(): ?string
{
    if (is_editor_role()) {
        $city = $_SESSION['admin_city'] ?? null;
        return ($city !== null && $city !== '') ? $city : null;
    }
    return null;
}

function is_admin_role(): bool
{
    return current_admin_role() === 'admin';
}

function is_editor_role(): bool
{
    return current_admin_role() === 'editor';
}

// مدير أو محرر: يملك صلاحية تحديث حالة التواصل وإدارة المناديب
function can_manage_status(): bool
{
    return is_admin_role() || is_editor_role();
}

function require_admin_role(): void
{
    require_login();

    if (!is_admin_role()) {
        header('Location: index.php');
        exit;
    }
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function csrf_check(): bool
{
    $token = $_POST['csrf_token'] ?? '';

    return is_string($token) && $token !== '' && hash_equals($_SESSION['csrf_token'] ?? '', $token);
}
