<?php
require_once __DIR__ . '/includes/auth.php';

$error = '';
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && $pdo instanceof PDO) {
    if (!verify_csrf()) {
        $error = 'درخواست نامعتبر بود.';
    } else {
        $satisfaction = $_POST['satisfaction'] ?? '';
        $favoriteContent = $_POST['favorite_content'] ?? '';
        $siteRating = (int)($_POST['site_rating'] ?? 5);
        $suggestion = trim($_POST['suggestion'] ?? '');

        $validSat = ['خیلی زیاد', 'زیاد', 'متوسط', 'کم', 'خیلی کم'];
        $validFav = ['غذای ایرانی', 'فست‌فود', 'دسر', 'غذای سالم'];

        if (!in_array($satisfaction, $validSat, true) || !in_array($favoriteContent, $validFav, true)) {
            $error = 'لطفاً به پرسش‌های نظرسنجی پاسخ دهید.';
        } else {
            $siteRating = max(1, min(5, $siteRating));
            $uid = is_logged_in() ? current_user()['id'] : null;
            $stmt = $pdo->prepare("INSERT INTO survey_answers (user_id, satisfaction, favorite_content, site_rating, suggestion) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$uid, $satisfaction, $favoriteContent, $siteRating, $suggestion]);
            set_flash('success', 'پاسخ نظرسنجی شما با موفقیت در پایگاه داده ذخیره شد. از همراهی شما سپاسگزاریم!');
            redirect('survey.php');
        }
    }
}

$pageTitle = 'فرم نظرسنجی | آشپزی من';
require_once __DIR__ . '/includes/header.php';
?>

<section class="split-card-section">
    <div class="split-form-card">
        <h1 class="form-card-title">نظر شما به بهتر شدن سایت کمک می‌کند</h1>

        <?php if ($error !== ''): ?>
            <div class="alert alert-error"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="post" action="survey.php" class="styled-form">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

            <div class="survey-question-block">
                <label class="survey-q-title">۱) میزان رضایت شما از سایت چقدر است؟</label>
                <div class="radio-pills">
                    <?php foreach (['خیلی زیاد', 'زیاد', 'متوسط', 'کم', 'خیلی کم'] as $idx => $opt): ?>
                        <label class="radio-pill">
                            <input type="radio" name="satisfaction" value="<?= e($opt) ?>" <?= $idx === 0 ? 'checked' : '' ?> required>
                            <span><?= e($opt) ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="survey-question-block">
                <label class="survey-q-title">۲) بیشتر به کدام نوع محتوا علاقه دارید؟</label>
                <div class="radio-pills">
                    <?php foreach (['غذای ایرانی', 'فست‌فود', 'دسر', 'غذای سالم'] as $idx => $opt): ?>
                        <label class="radio-pill">
                            <input type="radio" name="favorite_content" value="<?= e($opt) ?>" <?= $idx === 0 ? 'checked' : '' ?> required>
                            <span><?= e($opt) ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="survey-question-block">
                <label class="survey-q-title">۳) سیستم امتیازدهی ۵ ستاره به سایت</label>
                <p class="survey-helper">کاربران پس از مشاهده دستور پخت و مواد اولیه در پایین صفحه هر غذا نیز می‌توانند امتیاز ۵ ستاره بدهند.</p>
                <div class="star-picker" role="radiogroup" aria-label="امتیاز به سایت">
                    <?php for ($s = 5; $s >= 1; $s--): ?>
                        <input type="radio" id="sv-star-<?= $s ?>" name="site_rating" value="<?= $s ?>" <?= $s === 5 ? 'checked' : '' ?>>
                        <label for="sv-star-<?= $s ?>" title="<?= fa_num($s) ?> ستاره">★</label>
                    <?php endfor; ?>
                </div>
            </div>

            <div class="form-field">
                <label for="sv-suggestion">۴) چه پیشنهادی برای بهبود سایت دارید؟</label>
                <textarea id="sv-suggestion" name="suggestion" rows="4" placeholder="پیشنهاد یا دیدگاه ارزشمند خود را بنویسید..."></textarea>
            </div>

            <button type="submit" class="btn btn-primary btn-block">ثبت نظر</button>
        </form>
    </div>

    <div class="split-media-card survey-media-wrap">
        <div class="floating-survey-badge">کامنت عالیه! ♡ ★★★★★</div>
        <img src="<?= e(asset_url('assets/images/survey-kebab.png')) ?>" alt="چلوکباب کوبیده با برنج زعفرانی">
        <p class="media-caption">پاسخ‌ها در پایگاه داده ذخیره و برای مدیر قابل مشاهده‌اند.</p>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
