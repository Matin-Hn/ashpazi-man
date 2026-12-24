<?php
$pageTitle = 'دسته‌بندی و فهرست غذاها | آشپزی من';
require_once __DIR__ . '/includes/header.php';

$slug = trim($_GET['slug'] ?? '');
$subSlug = trim($_GET['sub'] ?? '');
$timeFilter = trim($_GET['time'] ?? '');
$difficultyFilter = trim($_GET['difficulty'] ?? '');
$sort = trim($_GET['sort'] ?? 'newest');

$currentCategory = null;
$subCategories = [];
$allMainCategories = [];
$recipes = [];
$userFavIds = [];

// ثبت یا حذف علاقه‌مندی
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['toggle_favorite_id']) && $pdo instanceof PDO) {
    if (!is_logged_in()) {
        set_flash('info', 'برای افزودن به علاقه‌مندی‌ها ابتدا وارد حساب کاربری شوید.');
        redirect('login.php?redirect=' . urlencode('category.php?' . ($_SERVER['QUERY_STRING'] ?? '')));
    }
    if (verify_csrf()) {
        $favRecipeId = (int)$_POST['toggle_favorite_id'];
        $uid = current_user()['id'];
        $exists = $pdo->prepare("SELECT id FROM favorites WHERE user_id = ? AND recipe_id = ?");
        $exists->execute([$uid, $favRecipeId]);
        if ($exists->fetchColumn()) {
            $pdo->prepare("DELETE FROM favorites WHERE user_id = ? AND recipe_id = ?")->execute([$uid, $favRecipeId]);
            set_flash('info', 'دستور پخت از علاقه‌مندی‌های شما حذف شد.');
        } else {
            $pdo->prepare("INSERT INTO favorites (user_id, recipe_id) VALUES (?, ?)")->execute([$uid, $favRecipeId]);
            set_flash('success', 'دستور پخت به لیست علاقه‌مندی‌های شما اضافه شد.');
        }
        redirect('category.php?' . ($_SERVER['QUERY_STRING'] ?? ''));
    }
}

if ($pdo instanceof PDO) {
    $allMainCategories = $pdo->query("SELECT * FROM categories WHERE parent_id IS NULL ORDER BY sort_order ASC")->fetchAll();

    if ($slug !== '') {
        $stmt = $pdo->prepare("SELECT * FROM categories WHERE slug = ? AND parent_id IS NULL LIMIT 1");
        $stmt->execute([$slug]);
        $currentCategory = $stmt->fetch();
        if ($currentCategory) {
            $subStmt = $pdo->prepare("SELECT * FROM categories WHERE parent_id = ? ORDER BY sort_order ASC");
            $subStmt->execute([$currentCategory['id']]);
            $subCategories = $subStmt->fetchAll();
        }
    }

    if (is_logged_in()) {
        $fStmt = $pdo->prepare("SELECT recipe_id FROM favorites WHERE user_id = ?");
        $fStmt->execute([current_user()['id']]);
        $userFavIds = $fStmt->fetchAll(PDO::FETCH_COLUMN);
    }

    $where = ['1=1'];
    $params = [];

    if ($currentCategory) {
        $where[] = 'r.category_id = ?';
        $params[] = $currentCategory['id'];
    }

    if ($subSlug !== '') {
        $where[] = 'sc.slug = ?';
        $params[] = $subSlug;
    }

    if ($difficultyFilter !== '' && in_array($difficultyFilter, ['آسان', 'متوسط', 'سخت'], true)) {
        $where[] = 'r.difficulty = ?';
        $params[] = $difficultyFilter;
    }

    if ($timeFilter === 'fast') {
        $where[] = '(r.prep_time + r.cook_time) <= 30';
    } elseif ($timeFilter === 'medium') {
        $where[] = '(r.prep_time + r.cook_time) > 30 AND (r.prep_time + r.cook_time) <= 60';
    } elseif ($timeFilter === 'long') {
        $where[] = '(r.prep_time + r.cook_time) > 60';
    }

    $orderBy = 'r.created_at DESC, r.id DESC';
    if ($sort === 'popular') {
        $orderBy = 'avg_rating DESC, like_count DESC, r.views_count DESC';
    }

    $sql = "
        SELECT r.*, c.name AS category_name, c.slug AS category_slug, sc.name AS sub_name,
               (SELECT ri.image_path FROM recipe_images ri WHERE ri.recipe_id = r.id ORDER BY FIELD(ri.image_type, 'final', 'ingredients', 'step'), ri.sort_order ASC LIMIT 1) AS cover_image,
               COALESCE((SELECT AVG(rt.rating) FROM ratings rt WHERE rt.recipe_id = r.id), 0) AS avg_rating,
               (SELECT COUNT(*) FROM ratings rt WHERE rt.recipe_id = r.id) AS rating_count,
               (SELECT COUNT(*) FROM comments cm WHERE cm.recipe_id = r.id AND cm.status = 'approved') AS comment_count,
               (SELECT COUNT(*) FROM likes lk WHERE lk.recipe_id = r.id AND lk.reaction = 'like') AS like_count
        FROM recipes r
        JOIN categories c ON c.id = r.category_id
        LEFT JOIN categories sc ON sc.id = r.subcategory_id
        WHERE " . implode(' AND ', $where) . "
        ORDER BY {$orderBy}
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $recipes = $stmt->fetchAll();
}

$headingTitle = $currentCategory ? $currentCategory['name'] : 'همه دستورهای پخت';
?>

<section class="page-banner">
    <div>
        <span class="page-kicker">دسته‌بندی غذاها</span>
        <h1><?= e($headingTitle) ?></h1>
        <p><?= $currentCategory ? e($currentCategory['description']) : 'فهرست کامل غذاها به همراه فیلتر زمان آماده‌سازی، سختی و مرتب‌سازی' ?></p>
    </div>
    <div class="banner-count-badge">
        <?= fa_num(count($recipes)) ?> دستور پخت
    </div>
</section>

<!-- فیلترهای جست‌وجو -->
<section class="filter-panel">
    <form method="get" action="category.php" class="filter-form">
        <div class="filter-group">
            <label for="f-slug">نوع غذا (دسته)</label>
            <select name="slug" id="f-slug">
                <option value="">همه دسته‌ها</option>
                <?php foreach ($allMainCategories as $cat): ?>
                    <option value="<?= e($cat['slug']) ?>" <?= $slug === $cat['slug'] ? 'selected' : '' ?>>
                        <?= e($cat['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <?php if (!empty($subCategories)): ?>
            <div class="filter-group">
                <label for="f-sub">زیرمجموعه</label>
                <select name="sub" id="f-sub">
                    <option value="">همه زیرمجموعه‌ها</option>
                    <?php foreach ($subCategories as $sub): ?>
                        <option value="<?= e($sub['slug']) ?>" <?= $subSlug === $sub['slug'] ? 'selected' : '' ?>>
                            <?= e($sub['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        <?php endif; ?>

        <div class="filter-group">
            <label for="f-time">زمان آماده‌سازی و پخت</label>
            <select name="time" id="f-time">
                <option value="">همه زمان‌ها</option>
                <option value="fast" <?= $timeFilter === 'fast' ? 'selected' : '' ?>>سریع (تا ۳۰ دقیقه)</option>
                <option value="medium" <?= $timeFilter === 'medium' ? 'selected' : '' ?>>متوسط (۳۰ تا ۶۰ دقیقه)</option>
                <option value="long" <?= $timeFilter === 'long' ? 'selected' : '' ?>>زمان‌بر (بیش از ۱ ساعت)</option>
            </select>
        </div>

        <div class="filter-group">
            <label for="f-diff">سختی پخت</label>
            <select name="difficulty" id="f-diff">
                <option value="">همه سطوح</option>
                <option value="آسان" <?= $difficultyFilter === 'آسان' ? 'selected' : '' ?>>آسان</option>
                <option value="متوسط" <?= $difficultyFilter === 'متوسط' ? 'selected' : '' ?>>متوسط</option>
                <option value="سخت" <?= $difficultyFilter === 'سخت' ? 'selected' : '' ?>>سخت</option>
            </select>
        </div>

        <div class="filter-group">
            <label for="f-sort">مرتب‌سازی</label>
            <select name="sort" id="f-sort">
                <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>جدیدترین</option>
                <option value="popular" <?= $sort === 'popular' ? 'selected' : '' ?>>محبوب‌ترین</option>
            </select>
        </div>

        <div class="filter-actions">
            <button type="submit" class="btn btn-primary">اعمال فیلتر</button>
            <a href="category.php" class="btn btn-outline-dark">پاک کردن</a>
        </div>
    </form>
</section>

<!-- فهرست ردیفی غذاها -->
<section class="recipe-rows-list">
    <?php if (empty($recipes)): ?>
        <div class="empty-state">
            <p>در این فیلتر یا دسته‌بندی هنوز غذایی یافت نشد.</p>
            <a href="category.php" class="btn btn-primary">نمایش همه غذاها</a>
        </div>
    <?php else: ?>
        <?php foreach ($recipes as $recipe): ?>
            <?php $isFav = in_array($recipe['id'], $userFavIds); ?>
            <article class="recipe-row-card">
                <a href="recipe.php?id=<?= (int)$recipe['id'] ?>" class="recipe-row-thumb">
                    <img src="<?= e(asset_url($recipe['cover_image'] ?: 'assets/images/recipes/ghormeh-final.jpg')) ?>" alt="<?= e($recipe['title']) ?>">
                </a>

                <div class="recipe-row-info">
                    <div class="recipe-row-badges">
                        <span class="pill-tag"><?= e($recipe['category_name']) ?></span>
                        <?php if (!empty($recipe['sub_name'])): ?>
                            <span class="pill-tag pill-soft"><?= e($recipe['sub_name']) ?></span>
                        <?php endif; ?>
                        <span class="pill-tag pill-soft">سختی: <?= e($recipe['difficulty']) ?></span>
                    </div>

                    <h2 class="recipe-row-title">
                        <a href="recipe.php?id=<?= (int)$recipe['id'] ?>"><?= e($recipe['title']) ?></a>
                    </h2>
                    <p class="recipe-row-desc"><?= e($recipe['short_description']) ?></p>

                    <div class="recipe-row-stats">
                        <span><?= render_stars_html((float)$recipe['avg_rating']) ?> <strong><?= fa_num(number_format((float)$recipe['avg_rating'], 1)) ?></strong> از ۵</span>
                        <span>💬 <?= fa_num((int)$recipe['comment_count']) ?> دیدگاه</span>
                        <span>⏱ <?= e(format_duration((int)$recipe['prep_time'] + (int)$recipe['cook_time'])) ?></span>
                        <span>♥ <?= fa_num((int)$recipe['like_count']) ?> پسند</span>
                    </div>
                </div>

                <div class="recipe-row-actions">
                    <a href="recipe.php?id=<?= (int)$recipe['id'] ?>" class="btn btn-primary">مشاهده دستور</a>
                    <form method="post" action="category.php?<?= e($_SERVER['QUERY_STRING'] ?? '') ?>">
                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="toggle_favorite_id" value="<?= (int)$recipe['id'] ?>">
                        <button type="submit" class="btn <?= $isFav ? 'btn-olive' : 'btn-outline-dark' ?>">
                            <?= $isFav ? '★ در علاقه‌مندی‌ها' : '☆ افزودن به علاقه‌مندی‌ها' ?>
                        </button>
                    </form>
                </div>
            </article>
        <?php endforeach; ?>
    <?php endif; ?>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
