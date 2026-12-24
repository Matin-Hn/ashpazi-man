<?php
require_once __DIR__ . '/includes/auth.php';

if (is_logged_in()) {
    redirect('index.php');
}

$errors = [];
$fullName = '';
$email = '';
$phone = '';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && $pdo instanceof PDO) {
    if (!verify_csrf()) {
        $errors[] = 'خطای امنیتی فرم. لطفاً دوباره تلاش کنید.';
    } else {
        $fullName = trim($_POST['full_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirm = $_POST['password_confirm'] ?? '';
        $terms = !empty($_POST['accept_terms']);

        if (mb_strlen($fullName) < 2) {
            $errors[] = 'لطفاً نام و نام خانوادگی معتبر وارد کنید.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'لطفاً یک نشانی ایمیل معتبر وارد کنید.';
        }
        if ($phone !== '' && !preg_match('/^[0-9+\-\s]{8,15}$/', $phone)) {
            $errors[] = 'فرمت شماره همراه صحیح نیست.';
        }
        if (mb_strlen($password) < 6) {
            $errors[] = 'رمز عبور باید حداقل ۶ کاراکتر باشد.';
        }
        if ($password !== $confirm) {
            $errors[] = 'رمز عبور و تکرار آن یکسان نیستند.';
        }
        if (!$terms) {
            $errors[] = 'پذیرش قوانین و حریم خصوصی سایت الزامی است.';
        }

        if (empty($errors)) {
            $check = $pdo->prepare("SELECT id FROM users WHERE email = ? OR (? <> '' AND phone = ?) LIMIT 1");
            $check->execute([$email, $phone, $phone]);
            if ($check->fetchColumn()) {
                $errors[] = 'کاربری با این ایمیل یا شماره همراه قبلاً ثبت‌نام کرده است.';
            } else {
                $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 10]);
                $stmt = $pdo->prepare("INSERT INTO users (full_name, email, phone, password_hash, role) VALUES (?, ?, ?, ?, 'user')");
                $stmt->execute([$fullName, $email, $phone !== '' ? $phone : null, $hash]);
                $newId = (int)$pdo->lastInsertId();

                login_user_session([
                    'id' => $newId,
                    'full_name' => $fullName,
                    'email' => $email,
                    'role' => 'user',
                ], false, $pdo);

                set_flash('success', 'حساب کاربری شما با موفقیت ساخته شد!');
                redirect('index.php');
            }
        }
    }
}

$pageTitle = 'ثبت‌نام کاربران | آشپزی من';
require_once __DIR__ . '/includes/header.php';
?>

<section class="split-card-section">
    <div class="split-form-card">
        <h1 class="form-card-title">ایجاد حساب کاربری جدید</h1>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-error">
                <ul class="error-list">
                    <?php foreach ($errors as $err): ?>
                        <li><?= e($err) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="post" action="register.php" class="styled-form">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

            <div class="form-field">
                <label for="reg-name">نام و نام خانوادگی</label>
                <input type="text" id="reg-name" name="full_name" value="<?= e($fullName) ?>" placeholder="نام و نام خانوادگی خود را وارد کنید" required>
            </div>

            <div class="form-field">
                <label for="reg-email">ایمیل</label>
                <input type="email" id="reg-email" name="email" value="<?= e($email) ?>" placeholder="example@email.com" required>
            </div>

            <div class="form-field">
                <label for="reg-phone">شماره همراه (اختیاری)</label>
                <input type="text" id="reg-phone" name="phone" value="<?= e($phone) ?>" placeholder="مثلاً 09123456789">
            </div>

            <div class="form-field">
                <label for="reg-pass">رمز عبور</label>
                <input type="password" id="reg-pass" name="password" placeholder="حداقل ۶ کاراکتر" required>
            </div>

            <div class="form-field">
                <label for="reg-confirm">تکرار رمز عبور</label>
                <input type="password" id="reg-confirm" name="password_confirm" placeholder="رمز عبور را دوباره وارد کنید" required>
            </div>

            <div class="form-options-row">
                <label class="checkbox-label">
                    <input type="checkbox" name="accept_terms" value="1" required>
                    <span>قوانین و حریم خصوصی سایت را می‌پذیرم.</span>
                </label>
            </div>

            <button type="submit" class="btn btn-primary btn-block">ثبت‌نام</button>
        </form>

        <p class="form-switch-link">
            قبلاً ثبت‌نام کرده‌اید؟ <a href="login.php">وارد حساب شوید.</a>
        </p>
    </div>

    <div class="split-media-card">
        <img src="<?= e(asset_url('assets/images/auth-pasta.png')) ?>" alt="پاستا پنه آلفردو">
        <p class="media-caption">پس از ثبت‌نام، حساب کاربری ساخته می‌شود و می‌توانید دیدگاه، امتیاز و علاقه‌مندی ثبت کنید.</p>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
