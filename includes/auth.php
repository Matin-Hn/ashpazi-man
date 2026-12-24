<?php
// مدیریت سشن و ورود کاربران

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/functions.php';

// بررسی کوکی مرا به خاطر بسپار
if (empty($_SESSION['user_id']) && !empty($_COOKIE['ashpazi_remember']) && $pdo instanceof PDO) {
    $token = $_COOKIE['ashpazi_remember'];
    $stmt = $pdo->prepare("SELECT id, full_name, email, role FROM users WHERE remember_token = ? LIMIT 1");
    $stmt->execute([$token]);
    $user = $stmt->fetch();
    if ($user) {
        $_SESSION['user_id'] = (int)$user['id'];
        $_SESSION['user_name'] = $user['full_name'];
        $_SESSION['user_email'] = $user['email'];
        $_SESSION['user_role'] = $user['role'];
    }
}

function is_logged_in(): bool
{
    return !empty($_SESSION['user_id']);
}

function is_admin(): bool
{
    return is_logged_in() && (($_SESSION['user_role'] ?? '') === 'admin');
}

function current_user(): ?array
{
    if (!is_logged_in()) {
        return null;
    }
    return [
        'id'    => (int)$_SESSION['user_id'],
        'name'  => $_SESSION['user_name'] ?? '',
        'email' => $_SESSION['user_email'] ?? '',
        'role'  => $_SESSION['user_role'] ?? 'user',
    ];
}

function login_user_session(array $user, bool $remember = false, ?PDO $pdo = null): void
{
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int)$user['id'];
    $_SESSION['user_name'] = $user['full_name'];
    $_SESSION['user_email'] = $user['email'];
    $_SESSION['user_role'] = $user['role'];

    if ($remember && $pdo instanceof PDO) {
        $token = bin2hex(random_bytes(32));
        $stmt = $pdo->prepare("UPDATE users SET remember_token = ? WHERE id = ?");
        $stmt->execute([$token, $user['id']]);
        setcookie('ashpazi_remember', $token, time() + (86400 * 30), '/', '', false, true);
    }
}

function require_login(?string $redirectBack = null): void
{
    if (!is_logged_in()) {
        $target = $redirectBack ?: ($_SERVER['REQUEST_URI'] ?? 'index.php');
        set_flash('info', 'برای دسترسی به این بخش ابتدا وارد حساب کاربری خود شوید.');
        redirect('login.php?redirect=' . urlencode(basename($target)));
    }
}

function require_admin(): void
{
    if (!is_admin()) {
        set_flash('error', 'دسترسی به پنل مدیریت فقط برای مدیر سایت مجاز است.');
        redirect('login.php?redirect=admin.php');
    }
}
