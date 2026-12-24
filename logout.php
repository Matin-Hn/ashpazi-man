<?php
require_once __DIR__ . '/includes/auth.php';

if ($pdo instanceof PDO && is_logged_in()) {
    $pdo->prepare("UPDATE users SET remember_token = NULL WHERE id = ?")->execute([current_user()['id']]);
}

setcookie('ashpazi_remember', '', time() - 3600, '/');
$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
}
session_destroy();

session_start();
set_flash('info', 'با موفقیت از حساب کاربری خود خارج شدید.');
redirect('index.php');
