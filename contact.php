<?php
require_once __DIR__ . '/includes/auth.php';

$error = '';
$fullName = is_logged_in() ? current_user()['name'] : '';
$email = is_logged_in() ? current_user()['email'] : '';
$subject = '';
$messageBody = '';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && $pdo instanceof PDO) {
    if (!verify_csrf()) {
        $error = 'خطای امنیتی فرم. لطفاً دوباره تلاش کنید.';
    } else {
        $fullName = trim($_POST['full_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $subject = trim($_POST['subject'] ?? '');
        $messageBody = trim($_POST['message'] ?? '');

        if (mb_strlen($fullName) < 2 || !filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($subject) < 2 || mb_strlen($messageBody) < 5) {
            $error = 'لطفاً تمام فیلدهای نام، ایمیل معتبر، موضوع و متن پیام را به‌درستی تکمیل کنید.';
        } else {
            $stmt = $pdo->prepare("INSERT INTO contact_messages (full_name, email, subject, message) VALUES (?, ?, ?, ?)");
            $stmt->execute([$fullName, $email, $subject, $messageBody]);
            set_flash('success', 'پیام شما با موفقیت ارسال و ثبت شد. همکاران ما در اولین فرصت پاسخ خواهند داد.');
            redirect('contact.php');
        }
    }
}

$pageTitle = 'تماس با ما | آشپزی من';
require_once __DIR__ . '/includes/header.php';
?>

<section class="split-card-section">
    <div class="split-form-card">
        <h1 class="form-card-title">فرم ارسال پیام</h1>

        <?php if ($error !== ''): ?>
            <div class="alert alert-error"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="post" action="contact.php" class="styled-form">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

            <div class="form-field">
                <label for="c-name">نام و نام خانوادگی</label>
                <input type="text" id="c-name" name="full_name" value="<?= e($fullName) ?>" placeholder="نام خود را وارد کنید" required>
            </div>

            <div class="form-field">
                <label for="c-email">ایمیل</label>
                <input type="email" id="c-email" name="email" value="<?= e($email) ?>" placeholder="example@email.com" required>
            </div>

            <div class="form-field">
                <label for="c-subject">موضوع پیام</label>
                <input type="text" id="c-subject" name="subject" value="<?= e($subject) ?>" placeholder="موضوع پیام را بنویسید" required>
            </div>

            <div class="form-field">
                <label for="c-msg">متن پیام</label>
                <textarea id="c-msg" name="message" rows="5" placeholder="متن پیام یا پیشنهاد خود را بنویسید..." required><?= e($messageBody) ?></textarea>
            </div>

            <button type="submit" class="btn btn-primary btn-block">ارسال پیام</button>
        </form>

        <div class="contact-channels-box">
            <strong>راه‌های ارتباطی:</strong>
            <span>📧 info@ashpaziman.ir</span>
            <span>📞 ۰۲۱-۸۸۷۷۶۶۵۵</span>
            <span>💬 ارسال پیام مستقیم از طریق سایت</span>
        </div>
    </div>

    <div class="split-media-card">
        <img src="<?= e(asset_url('assets/images/contact-cake.png')) ?>" alt="کیک شکلاتی خیس خانگی">
        <p class="media-caption">راه‌های ارتباطی: ایمیل، تلفن و ارسال پیام از طریق سایت</p>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
