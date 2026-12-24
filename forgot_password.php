<?php
require_once __DIR__ . '/includes/auth.php';

$message = '';
$error = '';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && $pdo instanceof PDO) {
    if (!verify_csrf()) {
        $error = 'درخواست نامعتبر بود.';
    } else {
        $email = trim($_POST['email'] ?? '');
        $newPass = $_POST['new_password'] ?? '';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'لطفاً ایمیل معتبر وارد کنید.';
        } elseif (mb_strlen($newPass) < 6) {
            $error = 'رمز عبور جدید باید حداقل ۶ کاراکتر باشد.';
        } else {
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
            $stmt->execute([$email]);
            $uid = $stmt->fetchColumn();
            if ($uid) {
                $hash = password_hash($newPass, PASSWORD_BCRYPT, ['cost' => 10]);
                $pdo->prepare("UPDATE users SET password_hash = ? WHERE id = ?")->execute([$hash, $uid]);
                set_flash('success', 'رمز عبور حساب شما با موفقیت بازنشانی شد. اکنون وارد شوید.');
                redirect('login.php');
            } else {
                $error = 'حساب کاربری با این ایمیل یافت نشد.';
            }
        }
    }
}

$pageTitle = 'بازیابی رمز عبور | آشپزی من';
require_once __DIR__ . '/includes/header.php';
?>

<section class="split-card-section">
    <div class="split-form-card">
        <h1 class="form-card-title">بازیابی رمز عبور</h1>
        <p class="muted">ایمیل حساب کاربری و رمز عبور جدید خود را وارد کنید.</p>

        <?php if ($error !== ''): ?>
            <div class="alert alert-error"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="post" action="forgot_password.php" class="styled-form">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

            <div class="form-field">
                <label for="fp-email">ایمیل ثبت‌شده</label>
                <input type="email" id="fp-email" name="email" placeholder="example@email.com" required>
            </div>

            <div class="form-field">
                <label for="fp-pass">رمز عبور جدید</label>
                <input type="password" id="fp-pass" name="new_password" placeholder="حداقل ۶ کاراکتر" required>
            </div>

            <button type="submit" class="btn btn-primary btn-block">تغییر رمز عبور</button>
        </form>

        <p class="form-switch-link">
            <a href="login.php">بازگشت به صفحه ورود</a>
        </p>
    </div>

    <div class="split-media-card">
        <img src="<?= e(asset_url('assets/images/auth-tahchin.jpg')) ?>" alt="ته‌چین زعفرانی">
        <p class="media-caption">امنیت و دسترسی آسان به حساب کاربری در آشپزی من</p>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
