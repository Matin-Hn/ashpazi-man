<?php
require_once __DIR__ . '/includes/auth.php';

$redirectTarget = safe_redirect_target($_GET['redirect'] ?? ($_POST['redirect'] ?? ''));
if ($redirectTarget === 'index.php' && !empty($_SERVER['HTTP_REFERER'])) {
    $refPath = basename(parse_url($_SERVER['HTTP_REFERER'], PHP_URL_PATH) ?: '');
    $refQuery = parse_url($_SERVER['HTTP_REFERER'], PHP_URL_QUERY);
    if ($refPath && !in_array($refPath, ['login.php', 'register.php', 'logout.php'], true)) {
        $redirectTarget = $refPath . ($refQuery ? '?' . $refQuery : '');
    }
}

if (is_logged_in()) {
    redirect($redirectTarget);
}

$error = '';
$identifier = '';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && $pdo instanceof PDO) {
    if (!verify_csrf()) {
        $error = 'خطای امنیتی فرم. لطفاً دوباره تلاش کنید.';
    } else {
        $identifier = trim($_POST['identifier'] ?? '');
        $password = $_POST['password'] ?? '';
        $remember = !empty($_POST['remember']);

        if ($identifier === '' || $password === '') {
            $error = 'لطفاً ایمیل یا شماره همراه و رمز عبور را وارد کنید.';
        } else {
            $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? OR phone = ? LIMIT 1");
            $stmt->execute([$identifier, $identifier]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password_hash'])) {
                login_user_session($user, $remember, $pdo);
                set_flash('success', 'خوش آمدید ' . $user['full_name'] . '!');
                redirect($redirectTarget ?: 'index.php');
            } else {
                $error = 'ایمیل/شماره همراه یا رمز عبور نادرست است.';
            }
        }
    }
}

$pageTitle = 'ورود به حساب کاربری | آشپزی من';
require_once __DIR__ . '/includes/header.php';
?>

<section class="split-card-section">
    <div class="split-form-card">
        <h1 class="form-card-title">ورود به حساب کاربری</h1>

        <?php if ($error !== ''): ?>
            <div class="alert alert-error"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="post" action="login.php" class="styled-form">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="redirect" value="<?= e($redirectTarget) ?>">

            <div class="form-field">
                <label for="login-id">ایمیل یا شماره همراه</label>
                <input type="text" id="login-id" name="identifier" value="<?= e($identifier) ?>" placeholder="ایمیل یا شماره همراه خود را وارد کنید" required>
            </div>

            <div class="form-field">
                <label for="login-pass">رمز عبور</label>
                <input type="password" id="login-pass" name="password" placeholder="رمز عبور خود را وارد کنید" required>
            </div>

            <div class="form-options-row">
                <label class="checkbox-label">
                    <input type="checkbox" name="remember" value="1">
                    <span>مرا به خاطر بسپار</span>
                </label>
                <a href="forgot_password.php" class="text-link">فراموشی رمز عبور؟</a>
            </div>

            <button type="submit" class="btn btn-primary btn-block">ورود</button>
        </form>

        <p class="form-switch-link">
            حساب کاربری ندارید؟ <a href="register.php">ثبت نام کنید.</a>
        </p>

        <div class="demo-credentials-box">
            <strong>حساب‌های آماده برای آزمایش:</strong>
            <div>مدیر: <code>admin@ashpaziman.ir</code> | رمز: <code>admin123</code></div>
            <div>کاربر: <code>zeinab@ashpaziman.ir</code> | رمز: <code>123456</code></div>
        </div>
    </div>

    <div class="split-media-card">
        <img src="<?= e(asset_url('assets/images/auth-tahchin.jpg')) ?>" alt="ته‌چین زعفرانی مجلسی">
        <p class="media-caption">ورود موفق، کاربر را به صفحه قبل بازمی‌گرداند.</p>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
