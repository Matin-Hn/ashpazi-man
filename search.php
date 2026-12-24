<?php
$pageTitle = 'جست‌وجو و نتایج | آشپزی من';
require_once __DIR__ . '/includes/header.php';

$q = trim($_GET['q'] ?? '');
$ingredientQuery = trim($_GET['ingredient'] ?? '');
$catSlug = trim($_GET['category'] ?? '');
$maxTime = (int)($_GET['max_time'] ?? 0);

$categories = [];
$results = [];

if ($pdo instanceof PDO) {
    $categories = $pdo->query("SELECT * FROM categories WHERE parent_id IS NULL ORDER BY sort_order ASC")->fetchAll();

    $where = ['1=1'];
    $params = [];

    if ($q !== '') {
        $where[] = '(r.title LIKE ? OR r.short_description LIKE ? OR EXISTS (SELECT 1 FROM ingredients i WHERE i.recipe_id = r.id AND i.item_name LIKE ?))';
        $like = '%' . $q . '%';
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
    }

    if ($ingredientQuery !== '') {
        $where[] = 'EXISTS (SELECT 1 FROM ingredients i2 WHERE i2.recipe_id = r.id AND i2.item_name LIKE ?)';
        $params[] = '%' . $ingredientQuery . '%';
    }

    if ($catSlug !== '') {
        $where[] = 'c.slug = ?';
        $params[] = $catSlug;
    }

    if ($maxTime > 0) {
        $where[] = '(r.prep_time + r.cook_time) <= ?';
        $params[] = $maxTime;
    }

    $sql = "
        SELECT r.*, c.name AS category_name,
               (SELECT ri.image_path FROM recipe_images ri WHERE ri.recipe_id = r.id ORDER BY FIELD(ri.image_type, 'final', 'ingredients', 'step'), ri.sort_order ASC LIMIT 1) AS cover_image,
               COALESCE((SELECT AVG(rt.rating) FROM ratings rt WHERE rt.recipe_id = r.id), 0) AS avg_rating,
               (SELECT COUNT(*) FROM comments cm WHERE cm.recipe_id = r.id AND cm.status = 'approved') AS comment_count
        FROM recipes r
        JOIN categories c ON c.id = r.category_id
        WHERE " . implode(' AND ', $where) . "
        ORDER BY avg_rating DESC, r.views_count DESC
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $results = $stmt->fetchAll();
}
?>

<section class="page-banner">
    <div>
        <span class="page-kicker">جست‌وجو و نتایج</span>
        <h1>جست‌وجوی غذا و مواد اولیه</h1>
        <p>نام غذا یا ماده اولیه موجود در آشپزخانه‌تان را جست‌وجو کنید (الهام‌گرفته از الگوهای جست‌وجوی پیشرفته)</p>
    </div>
    <div class="banner-count-badge">
        <?= fa_num(count($results)) ?> نتیجه یافت شد
    </div>
</section>

<section class="filter-panel">
    <form method="get" action="search.php" class="filter-form">
        <div class="filter-group filter-wide">
            <label for="s-q">نام غذا یا کلمه کلیدی</label>
            <input type="text" id="s-q" name="q" value="<?= e($q) ?>" placeholder="مثلاً: قورمه‌سبزی، کیک، پاستا...">
        </div>

        <div class="filter-group filter-wide">
            <label for="s-ing">جست‌وجو بر اساس مواد اولیه</label>
            <input type="text" id="s-ing" name="ingredient" value="<?= e($ingredientQuery) ?>" placeholder="مثلاً: مرغ، آووکادو، لیمو، خامه...">
        </div>

        <div class="filter-group">
            <label for="s-cat">دسته‌بندی</label>
            <select name="category" id="s-cat">
                <option value="">همه دسته‌ها</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= e($cat['slug']) ?>" <?= $catSlug === $cat['slug'] ? 'selected' : '' ?>>
                        <?= e($cat['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="filter-group">
            <label for="s-time">حداکثر زمان کل</label>
            <select name="max_time" id="s-time">
                <option value="0">مهم نیست</option>
                <option value="30" <?= $maxTime === 30 ? 'selected' : '' ?>>حداکثر ۳۰ دقیقه</option>
                <option value="60" <?= $maxTime === 60 ? 'selected' : '' ?>>حداکثر ۶۰ دقیقه</option>
                <option value="120" <?= $maxTime === 120 ? 'selected' : '' ?>>حداکثر ۲ ساعت</option>
            </select>
        </div>

        <div class="filter-actions">
            <button type="submit" class="btn btn-primary">جست‌وجو</button>
            <a href="search.php" class="btn btn-outline-dark">پاک کردن</a>
        </div>
    </form>
</section>

<section class="recipe-rows-list">
    <?php if (empty($results)): ?>
        <div class="empty-state">
            <h2>نتیجه‌ای با این مشخصات پیدا نشد</h2>
            <p>کلمه کلیدی کوتاه‌تری امتحان کنید یا فیلترها را بازتر بگذارید.</p>
            <a href="search.php" class="btn btn-primary">نمایش همه دستورها</a>
        </div>
    <?php else: ?>
        <?php foreach ($results as $recipe): ?>
            <article class="recipe-row-card">
                <a href="recipe.php?id=<?= (int)$recipe['id'] ?>" class="recipe-row-thumb">
                    <img src="<?= e(asset_url($recipe['cover_image'] ?: 'assets/images/recipes/ghormeh-final.jpg')) ?>" alt="<?= e($recipe['title']) ?>">
                </a>
                <div class="recipe-row-info">
                    <div class="recipe-row-badges">
                        <span class="pill-tag"><?= e($recipe['category_name']) ?></span>
                        <span class="pill-tag pill-soft">سختی: <?= e($recipe['difficulty']) ?></span>
                    </div>
                    <h2 class="recipe-row-title">
                        <a href="recipe.php?id=<?= (int)$recipe['id'] ?>"><?= e($recipe['title']) ?></a>
                    </h2>
                    <p class="recipe-row-desc"><?= e($recipe['short_description']) ?></p>
                    <div class="recipe-row-stats">
                        <span><?= render_stars_html((float)$recipe['avg_rating']) ?> <?= fa_num(number_format((float)$recipe['avg_rating'], 1)) ?></span>
                        <span>⏱ <?= e(format_duration((int)$recipe['prep_time'] + (int)$recipe['cook_time'])) ?></span>
                        <span>💬 <?= fa_num((int)$recipe['comment_count']) ?> دیدگاه</span>
                    </div>
                </div>
                <div class="recipe-row-actions">
                    <a href="recipe.php?id=<?= (int)$recipe['id'] ?>" class="btn btn-primary">مشاهده دستور</a>
                </div>
            </article>
        <?php endforeach; ?>
    <?php endif; ?>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
