<?php
$pageTitle = 'آشپزی من | صفحه اصلی و آموزش تصویری دستور پخت';
require_once __DIR__ . '/includes/header.php';

$mainCategories = [];
$featuredRecipes = [];

if ($pdo instanceof PDO) {
    $mainCategories = $pdo->query("
        SELECT c.*, COUNT(r.id) AS recipe_count
        FROM categories c
        LEFT JOIN recipes r ON r.category_id = c.id
        WHERE c.parent_id IS NULL
        GROUP BY c.id
        ORDER BY c.sort_order ASC
        LIMIT 9
    ")->fetchAll();

    $featuredRecipes = $pdo->query("
        SELECT r.*, c.name AS category_name, c.slug AS category_slug,
               (SELECT ri.image_path FROM recipe_images ri WHERE ri.recipe_id = r.id ORDER BY FIELD(ri.image_type, 'final', 'ingredients', 'step'), ri.sort_order ASC LIMIT 1) AS cover_image,
               COALESCE((SELECT AVG(rt.rating) FROM ratings rt WHERE rt.recipe_id = r.id), 0) AS avg_rating,
               (SELECT COUNT(*) FROM ratings rt WHERE rt.recipe_id = r.id) AS rating_count,
               (SELECT COUNT(*) FROM likes lk WHERE lk.recipe_id = r.id AND lk.reaction = 'like') AS like_count
        FROM recipes r
        JOIN categories c ON c.id = r.category_id
        WHERE r.is_featured = 1
        ORDER BY r.id ASC
        LIMIT 6
    ")->fetchAll();
}
?>

<!-- بنر صفحه اصلی -->
<section class="hero-card">
    <div class="hero-content">
        <span class="hero-badge">✦ مرجع تخصصی آموزش آشپزی</span>
        <h1 class="hero-title">امروز چی بپزیم؟</h1>
        <p class="hero-subtitle">
            دستورهای خوشمزه را با آموزش تصویری و مرحله‌به‌مرحله یاد بگیرید؛ از تصویر یک‌جای مواد اولیه تا تک‌تک مراحل آماده سازی و پخت.
        </p>

        <div class="hero-actions">
            <a href="category.php" class="btn btn-primary btn-lg">مشاهده غذاها</a>
            <a href="search.php" class="btn btn-outline">جست‌وجو با مواد اولیه</a>
        </div>

        <form action="search.php" method="get" class="hero-search-form">
            <input type="text" name="q" placeholder="نام غذا یا مواد اولیه را بنویسید (مثلاً: قورمه‌سبزی، آووکادو، شکلات)..." aria-label="جست‌وجوی سریع غذا">
            <button type="submit" class="btn btn-primary">جست‌وجو</button>
        </form>
    </div>

    <div class="hero-media">
        <img src="<?= e(asset_url('assets/images/hero-cooking.jpg')) ?>" alt="میز غذاهای اصیل ایرانی و دستورهای آشپزی من">
    </div>
</section>

<!-- دسته‌بندی‌های محبوب -->
<section class="section-block">
    <div class="section-head">
        <div>
            <h2 class="section-title">دسته‌بندی‌های محبوب</h2>
            <p class="section-desc">رسیدن به غذای موردنظر با چند کلیک ساده در ۹ گروه اصلی</p>
        </div>
        <a href="category.php" class="section-link">مشاهده همه غذاها ←</a>
    </div>

    <div class="categories-grid-3x3">
        <?php foreach ($mainCategories as $cat): ?>
            <a href="category.php?slug=<?= e($cat['slug']) ?>" class="category-tile">
                <span class="category-icon"><?= e($cat['icon']) ?></span>
                <div class="category-info">
                    <h3><?= e($cat['name']) ?></h3>
                    <span class="category-meta"><?= fa_num((int)$cat['recipe_count']) ?> دستور پخت</span>
                </div>
            </a>
        <?php endforeach; ?>
    </div>
</section>

<!-- آموزش دیداری -->
<section class="section-block creativity-showcase">
    <div class="section-head">
        <div>
            <h2 class="section-title">آموزش دیداری و خلاقیت «آشپزی من»</h2>
            <p class="section-desc">برای هر غذا سه دسته تصویر اختصاصی می‌بینید تا هم نتیجه نهایی و هم کل روند آماده‌سازی برایتان شفاف باشد</p>
        </div>
        <a href="recipe.php?id=1" class="section-link">مشاهده نمونه در دستور قورمه‌سبزی ←</a>
    </div>

    <div class="creativity-grid">
        <article class="creativity-card accent-brown">
            <div class="creativity-thumb">
                <img src="<?= e(asset_url('assets/images/recipes/ghormeh-final.jpg')) ?>" alt="تصویر غذای نهایی">
            </div>
            <h3>۱. تصویر غذای نهایی</h3>
            <p>عکس اصلی و اشتهابرانگیز غذا در بالای صفحه و کارت‌های فهرست برای آشنایی با ظاهر نهایی.</p>
        </article>

        <article class="creativity-card accent-amber">
            <div class="creativity-thumb">
                <img src="<?= e(asset_url('assets/images/recipes/ghormeh-ingredients.jpg')) ?>" alt="تصویر یک‌جای مواد اولیه">
            </div>
            <h3>۲. تصویر یک‌جای مواد اولیه</h3>
            <p>نمایش ترکیبی همه مواد لازم کنار هم پیش از شروع آشپزی تا هیچ ماده اولیه‌ای فراموش نشود.</p>
        </article>

        <article class="creativity-card accent-olive">
            <div class="creativity-thumb">
                <img src="<?= e(asset_url('assets/images/recipes/ghormeh-step2.jpg')) ?>" alt="تصاویر گام‌به‌گام مراحل پخت">
            </div>
            <h3>۳. اسلایدر گام‌به‌گام مراحل پخت</h3>
            <p>چند عکس مجزا از خرد کردن، تفت دادن، ترکیب مواد و پخت به همراه توضیح دقیق هر مرحله.</p>
        </article>
    </div>
</section>

<!-- غذاهای منتخب -->
<section class="section-block">
    <div class="section-head">
        <div>
            <h2 class="section-title">غذاهای منتخب</h2>
            <p class="section-desc">محبوب‌ترین دستورهای آشپزی با بالاترین امتیاز کاربران</p>
        </div>
        <a href="category.php?sort=popular" class="section-link">محبوب‌ترین دستورها ←</a>
    </div>

    <div class="recipes-grid">
        <?php foreach ($featuredRecipes as $recipe): ?>
            <article class="recipe-card">
                <a href="recipe.php?id=<?= (int)$recipe['id'] ?>" class="recipe-card-img-wrap">
                    <img src="<?= e(asset_url($recipe['cover_image'] ?: 'assets/images/recipes/ghormeh-final.jpg')) ?>" alt="<?= e($recipe['title']) ?>">
                    <span class="recipe-cat-badge"><?= e($recipe['category_name']) ?></span>
                </a>
                <div class="recipe-card-body">
                    <h3 class="recipe-card-title">
                        <a href="recipe.php?id=<?= (int)$recipe['id'] ?>"><?= e($recipe['title']) ?></a>
                    </h3>
                    <p class="recipe-card-desc"><?= e($recipe['short_description']) ?></p>

                    <div class="recipe-card-meta">
                        <span>⏱ <?= e(format_duration((int)$recipe['prep_time'] + (int)$recipe['cook_time'])) ?></span>
                        <span><?= render_stars_html((float)$recipe['avg_rating']) ?> (<?= fa_num(number_format((float)$recipe['avg_rating'], 1)) ?>)</span>
                    </div>

                    <div class="recipe-card-footer">
                        <a href="recipe.php?id=<?= (int)$recipe['id'] ?>" class="btn btn-primary btn-block">مشاهده دستور</a>
                    </div>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
