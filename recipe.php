<?php
require_once __DIR__ . '/includes/auth.php';

$recipeId = (int)($_GET['id'] ?? 0);
if ($recipeId <= 0) {
    redirect('category.php');
}

// ثبت تعاملات کاربر (علاقه‌مندی، لایک، امتیاز و دیدگاه)
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && $pdo instanceof PDO) {
    if (!verify_csrf()) {
        set_flash('error', 'درخواست نامعتبر بود. لطفاً دوباره تلاش کنید.');
        redirect('recipe.php?id=' . $recipeId);
    }

    $action = $_POST['action'] ?? '';

    if (!is_logged_in()) {
        set_flash('info', 'برای ثبت نظر، رأی و افزودن به علاقه‌مندی‌ها ابتدا وارد حساب کاربری خود شوید.');
        redirect('login.php?redirect=' . urlencode('recipe.php?id=' . $recipeId));
    }

    $uid = current_user()['id'];

    if ($action === 'toggle_favorite') {
        $exists = $pdo->prepare("SELECT id FROM favorites WHERE user_id = ? AND recipe_id = ?");
        $exists->execute([$uid, $recipeId]);
        if ($exists->fetchColumn()) {
            $pdo->prepare("DELETE FROM favorites WHERE user_id = ? AND recipe_id = ?")->execute([$uid, $recipeId]);
            set_flash('info', 'دستور پخت از علاقه‌مندی‌های شما حذف شد.');
        } else {
            $pdo->prepare("INSERT INTO favorites (user_id, recipe_id) VALUES (?, ?)")->execute([$uid, $recipeId]);
            set_flash('success', 'دستور پخت به علاقه‌مندی‌های شما اضافه شد.');
        }
    } elseif ($action === 'reaction') {
        $reaction = $_POST['reaction'] ?? '';
        if (in_array($reaction, ['like', 'dislike'], true)) {
            $cur = $pdo->prepare("SELECT id, reaction FROM likes WHERE user_id = ? AND recipe_id = ?");
            $cur->execute([$uid, $recipeId]);
            $existing = $cur->fetch();
            if ($existing) {
                if ($existing['reaction'] === $reaction) {
                    $pdo->prepare("DELETE FROM likes WHERE id = ?")->execute([$existing['id']]);
                    set_flash('info', 'واکنش شما لغو شد.');
                } else {
                    $pdo->prepare("UPDATE likes SET reaction = ? WHERE id = ?")->execute([$reaction, $existing['id']]);
                    set_flash('success', 'واکنش شما به‌روزرسانی شد.');
                }
            } else {
                $pdo->prepare("INSERT INTO likes (recipe_id, user_id, reaction) VALUES (?, ?, ?)")->execute([$recipeId, $uid, $reaction]);
                set_flash('success', $reaction === 'like' ? 'این دستور را پسندیدید.' : 'بازخورد شما ثبت شد.');
            }
        }
    } elseif ($action === 'rate') {
        $stars = (int)($_POST['rating'] ?? 0);
        if ($stars >= 1 && $stars <= 5) {
            $stmt = $pdo->prepare("
                INSERT INTO ratings (recipe_id, user_id, rating) VALUES (?, ?, ?)
                ON DUPLICATE KEY UPDATE rating = VALUES(rating)
            ");
            $stmt->execute([$recipeId, $uid, $stars]);
            set_flash('success', 'امتیاز ' . fa_num($stars) . ' ستاره شما با موفقیت ثبت شد.');
        } else {
            set_flash('error', 'لطفاً بین ۱ تا ۵ ستاره انتخاب کنید.');
        }
    } elseif ($action === 'comment') {
        $text = trim($_POST['comment_text'] ?? '');
        if (mb_strlen($text) < 3) {
            set_flash('error', 'متن دیدگاه نباید کمتر از ۳ کاراکتر باشد.');
        } else {
            $stmt = $pdo->prepare("INSERT INTO comments (recipe_id, user_id, comment_text, status) VALUES (?, ?, ?, 'approved')");
            $stmt->execute([$recipeId, $uid, $text]);
            set_flash('success', 'دیدگاه شما با موفقیت ثبت و منتشر شد.');
        }
    } elseif ($action === 'report_comment') {
        $commentId = (int)($_POST['comment_id'] ?? 0);
        $reason = trim($_POST['report_reason'] ?? 'گزارش‌شده توسط کاربر');
        if ($commentId > 0) {
            $stmt = $pdo->prepare("UPDATE comments SET is_reported = 1, report_reason = ? WHERE id = ? AND recipe_id = ?");
            $stmt->execute([$reason, $commentId, $recipeId]);
            set_flash('info', 'دیدگاه برای بررسی در پنل مدیر گزارش شد.');
        }
    }

    redirect('recipe.php?id=' . $recipeId . '#reviews');
}

$recipe = null;
$images = [];
$ingredients = [];
$steps = [];
$comments = [];
$stats = ['avg_rating' => 0, 'rating_count' => 0, 'like_count' => 0, 'dislike_count' => 0];
$userState = ['is_fav' => false, 'reaction' => null, 'rating' => 0];

if ($pdo instanceof PDO) {
    $stmt = $pdo->prepare("
        SELECT r.*, c.name AS category_name, c.slug AS category_slug, sc.name AS sub_name, u.full_name AS author_name
        FROM recipes r
        JOIN categories c ON c.id = r.category_id
        LEFT JOIN categories sc ON sc.id = r.subcategory_id
        LEFT JOIN users u ON u.id = r.user_id
        WHERE r.id = ?
        LIMIT 1
    ");
    $stmt->execute([$recipeId]);
    $recipe = $stmt->fetch();

    if ($recipe) {
        $pdo->prepare("UPDATE recipes SET views_count = views_count + 1 WHERE id = ?")->execute([$recipeId]);

        $imgStmt = $pdo->prepare("
            SELECT * FROM recipe_images
            WHERE recipe_id = ?
            ORDER BY FIELD(image_type, 'final', 'ingredients', 'step'), sort_order ASC, id ASC
        ");
        $imgStmt->execute([$recipeId]);
        $images = $imgStmt->fetchAll();

        $ingStmt = $pdo->prepare("SELECT * FROM ingredients WHERE recipe_id = ? ORDER BY sort_order ASC, id ASC");
        $ingStmt->execute([$recipeId]);
        $ingredients = $ingStmt->fetchAll();

        $stepStmt = $pdo->prepare("SELECT * FROM recipe_steps WHERE recipe_id = ? ORDER BY step_number ASC, id ASC");
        $stepStmt->execute([$recipeId]);
        $steps = $stepStmt->fetchAll();

        $cmStmt = $pdo->prepare("
            SELECT cm.*, u.full_name
            FROM comments cm
            JOIN users u ON u.id = cm.user_id
            WHERE cm.recipe_id = ? AND cm.status = 'approved'
            ORDER BY cm.created_at DESC
        ");
        $cmStmt->execute([$recipeId]);
        $comments = $cmStmt->fetchAll();

        $rStat = $pdo->prepare("SELECT COALESCE(AVG(rating), 0) AS avg_r, COUNT(*) AS cnt FROM ratings WHERE recipe_id = ?");
        $rStat->execute([$recipeId]);
        $rRow = $rStat->fetch();
        $stats['avg_rating'] = (float)$rRow['avg_r'];
        $stats['rating_count'] = (int)$rRow['cnt'];

        $lStat = $pdo->prepare("SELECT reaction, COUNT(*) AS cnt FROM likes WHERE recipe_id = ? GROUP BY reaction");
        $lStat->execute([$recipeId]);
        foreach ($lStat->fetchAll() as $lr) {
            if ($lr['reaction'] === 'like') $stats['like_count'] = (int)$lr['cnt'];
            if ($lr['reaction'] === 'dislike') $stats['dislike_count'] = (int)$lr['cnt'];
        }

        if (is_logged_in()) {
            $uid = current_user()['id'];
            $fv = $pdo->prepare("SELECT 1 FROM favorites WHERE user_id = ? AND recipe_id = ?");
            $fv->execute([$uid, $recipeId]);
            $userState['is_fav'] = (bool)$fv->fetchColumn();

            $lk = $pdo->prepare("SELECT reaction FROM likes WHERE user_id = ? AND recipe_id = ?");
            $lk->execute([$uid, $recipeId]);
            $userState['reaction'] = $lk->fetchColumn() ?: null;

            $rt = $pdo->prepare("SELECT rating FROM ratings WHERE user_id = ? AND recipe_id = ?");
            $rt->execute([$uid, $recipeId]);
            $userState['rating'] = (int)($rt->fetchColumn() ?: 0);
        }
    }
}

if (!$recipe) {
    $pageTitle = 'دستور پخت یافت نشد | آشپزی من';
    require_once __DIR__ . '/includes/header.php';
    echo '<div class="empty-state"><h2>دستور پخت موردنظر یافت نشد</h2><a href="category.php" class="btn btn-primary">بازگشت به فهرست غذاها</a></div>';
    require_once __DIR__ . '/includes/footer.php';
    exit;
}

if (empty($images)) {
    $images[] = [
        'image_type' => 'final',
        'image_path' => 'assets/images/recipes/ghormeh-final.jpg',
        'title' => $recipe['title'],
        'alt_text' => $recipe['title'],
    ];
}

$pageTitle = $recipe['title'] . ' | آشپزی من';
require_once __DIR__ . '/includes/header.php';

$typeLabels = [
    'final'       => '۱. تصویر غذای نهایی',
    'ingredients' => '۲. تصویر یک‌جای مواد اولیه',
    'step'        => '۳. تصویر مراحل پخت',
];
$totalSlides = count($images);
?>

<nav class="breadcrumb" aria-label="مسیر صفحه">
    <a href="index.php">خانه</a>
    <span>/</span>
    <a href="category.php?slug=<?= e($recipe['category_slug']) ?>"><?= e($recipe['category_name']) ?></a>
    <span>/</span>
    <span><?= e($recipe['title']) ?></span>
</nav>

<!-- اسلایدر تصاویر دستور پخت -->
<section class="recipe-hero-card">
    <div class="recipe-slider-column">
        <div class="css-slider">
            <?php foreach ($images as $i => $img): ?>
                <input type="radio"
                       name="recipe-gallery"
                       id="slide-<?= $i ?>"
                       class="slider-radio"
                       <?= $i === 0 ? 'checked' : '' ?>>
            <?php endforeach; ?>

            <div class="slider-viewport">
                <?php foreach ($images as $i => $img):
                    $prevIdx = ($i - 1 + $totalSlides) % $totalSlides;
                    $nextIdx = ($i + 1) % $totalSlides;
                    $badgeText = $typeLabels[$img['image_type']] ?? 'تصویر دستور پخت';
                ?>
                    <figure class="slide-item slide-<?= $i ?>">
                        <img src="<?= e(asset_url($img['image_path'])) ?>" alt="<?= e($img['alt_text']) ?>">
                        <span class="slide-type-badge type-<?= e($img['image_type']) ?>"><?= e($badgeText) ?></span>
                        <span class="slide-counter"><?= fa_num($i + 1) ?> از <?= fa_num($totalSlides) ?></span>

                        <?php if ($totalSlides > 1): ?>
                            <label for="slide-<?= $prevIdx ?>" class="slider-arrow arrow-prev" title="تصویر قبلی">❯</label>
                            <label for="slide-<?= $nextIdx ?>" class="slider-arrow arrow-next" title="تصویر بعدی">❮</label>
                        <?php endif; ?>

                        <figcaption class="slide-caption">
                            <strong><?= e($img['title']) ?></strong>
                            <span><?= e($img['alt_text']) ?></span>
                        </figcaption>
                    </figure>
                <?php endforeach; ?>
            </div>

            <!-- تصاویر بیشتر -->
            <div class="slider-more-wrap">
                <div class="slider-more-header">
                    <span class="more-title">تصاویر بیشتر (نهایی، مواد اولیه یک‌جا و مراحل پخت)</span>
                    <span class="creativity-chip">✦ خلاقیت اختصاصی آشپزی من</span>
                </div>
                <div class="slider-thumbs">
                    <?php foreach ($images as $i => $img): ?>
                        <label for="slide-<?= $i ?>" class="thumb-item thumb-<?= $i ?>" title="<?= e($img['title']) ?>">
                            <img src="<?= e(asset_url($img['image_path'])) ?>" alt="<?= e($img['alt_text']) ?>">
                            <span class="thumb-label"><?= e($typeLabels[$img['image_type']] ?? 'تصویر') ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>

    <div class="recipe-summary-column">
        <div class="recipe-summary-top">
            <span class="pill-tag">دسته: <?= e($recipe['category_name']) ?></span>
            <?php if (!empty($recipe['sub_name'])): ?>
                <span class="pill-tag pill-soft"><?= e($recipe['sub_name']) ?></span>
            <?php endif; ?>
        </div>

        <h1 class="recipe-main-title"><?= e($recipe['title']) ?></h1>
        <p class="recipe-lead"><?= e($recipe['short_description']) ?></p>

        <div class="recipe-rating-summary">
            <?= render_stars_html($stats['avg_rating']) ?>
            <strong><?= fa_num(number_format($stats['avg_rating'], 1)) ?> از ۵</strong>
            <span class="muted">(<?= fa_num($stats['rating_count']) ?> رأی)</span>
        </div>

        <div class="recipe-specs-grid">
            <div class="spec-box">
                <span class="spec-label">آماده‌سازی</span>
                <strong><?= e(format_duration((int)$recipe['prep_time'])) ?></strong>
            </div>
            <div class="spec-box">
                <span class="spec-label">زمان پخت</span>
                <strong><?= e(format_duration((int)$recipe['cook_time'])) ?></strong>
            </div>
            <div class="spec-box">
                <span class="spec-label">تعداد نفرات</span>
                <strong>مناسب <?= fa_num((int)$recipe['servings']) ?> نفر</strong>
            </div>
            <div class="spec-box">
                <span class="spec-label">سختی</span>
                <strong><?= e($recipe['difficulty']) ?></strong>
            </div>
            <?php if (!empty($recipe['calories'])): ?>
                <div class="spec-box">
                    <span class="spec-label">ارزش غذایی</span>
                    <strong><?= e($recipe['calories']) ?></strong>
                </div>
            <?php endif; ?>
            <div class="spec-box">
                <span class="spec-label">بازدید</span>
                <strong><?= fa_num((int)$recipe['views_count']) ?> بار</strong>
            </div>
        </div>

        <div class="recipe-quick-actions">
            <form method="post" action="recipe.php?id=<?= $recipeId ?>">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="toggle_favorite">
                <button type="submit" class="btn <?= $userState['is_fav'] ? 'btn-olive' : 'btn-primary' ?> btn-block">
                    <?= $userState['is_fav'] ? '★ ذخیره شده در علاقه‌مندی‌ها (حذف)' : '☆ افزودن به علاقه‌مندی‌ها' ?>
                </button>
            </form>
        </div>
    </div>
</section>

<!-- مواد لازم و مراحل پخت -->
<section class="recipe-details-grid">
    <div class="ingredients-card">
        <h2 class="card-heading">مواد لازم برای <?= fa_num((int)$recipe['servings']) ?> نفر</h2>
        <ul class="ingredients-list">
            <?php foreach ($ingredients as $ing): ?>
                <li>
                    <span class="ing-name"><?= e($ing['item_name']) ?></span>
                    <span class="ing-amount"><?= e($ing['amount']) ?></span>
                </li>
            <?php endforeach; ?>
        </ul>

        <?php if (!empty($recipe['cooking_tips'])): ?>
            <div class="cooking-tips-box">
                <h3>💡 نکته‌های آشپزی</h3>
                <p><?= e($recipe['cooking_tips']) ?></p>
            </div>
        <?php endif; ?>
    </div>

    <div class="steps-card">
        <h2 class="card-heading">مراحل پخت</h2>
        <div class="steps-list">
            <?php foreach ($steps as $step): ?>
                <article class="step-row">
                    <div class="step-text-wrap">
                        <div class="step-number-badge"><?= fa_num((int)$step['step_number']) ?></div>
                        <div>
                            <h3 class="step-title"><?= e($step['title']) ?></h3>
                            <p class="step-instruction"><?= e($step['instruction']) ?></p>
                        </div>
                    </div>
                    <?php if (!empty($step['image_path'])): ?>
                        <div class="step-photo">
                            <img src="<?= e(asset_url($step['image_path'])) ?>" alt="مرحله <?= fa_num((int)$step['step_number']) ?>: <?= e($step['title']) ?>">
                        </div>
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- امتیاز و دیدگاه کاربران -->
<section id="reviews" class="reviews-section">
    <div class="reviews-grid">
        <div class="rate-box-card">
            <h2 class="card-heading">این دستور پخت را چطور ارزیابی می‌کنید؟</h2>

            <form method="post" action="recipe.php?id=<?= $recipeId ?>" class="star-rating-form">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="rate">
                <div class="star-picker" role="radiogroup" aria-label="امتیاز از ۱ تا ۵ ستاره">
                    <?php for ($s = 5; $s >= 1; $s--): ?>
                        <input type="radio" id="star-<?= $s ?>" name="rating" value="<?= $s ?>" <?= $userState['rating'] === $s ? 'checked' : '' ?>>
                        <label for="star-<?= $s ?>" title="<?= fa_num($s) ?> ستاره">★</label>
                    <?php endfor; ?>
                </div>
                <p class="rating-hint">امتیاز از ۱ تا ۵ ستاره (میانگین فعلی: <?= fa_num(number_format($stats['avg_rating'], 1)) ?>)</p>
                <button type="submit" class="btn btn-primary btn-sm">ثبت امتیاز ستاره‌ای</button>
            </form>

            <!-- لایک و دیسلایک -->
            <div class="reaction-buttons-wrap">
                <form method="post" action="recipe.php?id=<?= $recipeId ?>">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="action" value="reaction">
                    <input type="hidden" name="reaction" value="like">
                    <button type="submit" class="btn btn-like <?= $userState['reaction'] === 'like' ? 'is-selected' : '' ?>">
                        ♥ پسندیدم (<?= fa_num($stats['like_count']) ?>)
                    </button>
                </form>

                <form method="post" action="recipe.php?id=<?= $recipeId ?>">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="action" value="reaction">
                    <input type="hidden" name="reaction" value="dislike">
                    <button type="submit" class="btn btn-dislike <?= $userState['reaction'] === 'dislike' ? 'is-selected' : '' ?>">
                        نپسندیدم (<?= fa_num($stats['dislike_count']) ?>)
                    </button>
                </form>
            </div>

            <?php if (!is_logged_in()): ?>
                <p class="auth-notice">
                    برای ثبت نظر و رأی، <a href="login.php?redirect=<?= urlencode('recipe.php?id=' . $recipeId) ?>">ورود به حساب کاربری</a> لازم است.
                </p>
            <?php endif; ?>
        </div>

        <div class="comments-card">
            <h2 class="card-heading">دیدگاه کاربران (<?= fa_num(count($comments)) ?>)</h2>

            <form method="post" action="recipe.php?id=<?= $recipeId ?>" class="comment-form">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="comment">
                <textarea name="comment_text" rows="3" placeholder="نظر خود را درباره این دستور بنویسید..." required></textarea>
                <button type="submit" class="btn btn-primary">ثبت دیدگاه</button>
            </form>

            <div class="comments-list">
                <?php if (empty($comments)): ?>
                    <p class="muted">هنوز دیدگاهی برای این دستور ثبت نشده است. اولین نفر باشید!</p>
                <?php else: ?>
                    <?php foreach ($comments as $cm): ?>
                        <div class="comment-item">
                            <div class="comment-head">
                                <strong>👤 <?= e($cm['full_name']) ?></strong>
                                <span class="comment-date"><?= e(fa_num(date('Y/m/d', strtotime($cm['created_at'])))) ?></span>
                            </div>
                            <p class="comment-body"><?= e($cm['comment_text']) ?></p>
                            <div class="comment-actions">
                                <?php if ((int)$cm['is_reported'] === 1): ?>
                                    <span class="reported-label">گزارش شده برای بررسی مدیر</span>
                                <?php else: ?>
                                    <form method="post" action="recipe.php?id=<?= $recipeId ?>">
                                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                        <input type="hidden" name="action" value="report_comment">
                                        <input type="hidden" name="comment_id" value="<?= (int)$cm['id'] ?>">
                                        <input type="hidden" name="report_reason" value="گزارش شده توسط کاربر">
                                        <button type="submit" class="btn-text-report">⚑ گزارش دیدگاه</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
