<?php
$pageTitle = 'علاقه‌مندی‌های من | آشپزی من';
require_once __DIR__ . '/includes/auth.php';
require_login('favorites.php');

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['remove_recipe_id']) && $pdo instanceof PDO) {
    if (verify_csrf()) {
        $removeId = (int)$_POST['remove_recipe_id'];
        $pdo->prepare("DELETE FROM favorites WHERE user_id = ? AND recipe_id = ?")
            ->execute([current_user()['id'], $removeId]);
        set_flash('info', 'دستور پخت از علاقه‌مندی‌ها حذف شد.');
        redirect('favorites.php');
    }
}

$favorites = [];
if ($pdo instanceof PDO) {
    $stmt = $pdo->prepare("
        SELECT r.*, c.name AS category_name,
               (SELECT ri.image_path FROM recipe_images ri WHERE ri.recipe_id = r.id ORDER BY FIELD(ri.image_type, 'final', 'ingredients', 'step'), ri.sort_order ASC LIMIT 1) AS cover_image,
               COALESCE((SELECT AVG(rt.rating) FROM ratings rt WHERE rt.recipe_id = r.id), 0) AS avg_rating,
               f.created_at AS saved_at
        FROM favorites f
        JOIN recipes r ON r.id = f.recipe_id
        JOIN categories c ON c.id = r.category_id
        WHERE f.user_id = ?
        ORDER BY f.created_at DESC
    ");
    $stmt->execute([current_user()['id']]);
    $favorites = $stmt->fetchAll();
}

require_once __DIR__ . '/includes/header.php';
?>

<section class="page-banner">
    <div>
        <span class="page-kicker">حساب کاربری</span>
        <h1>علاقه‌مندی‌های من</h1>
        <p>دستورهای پخت ذخیره‌شده برای دسترسی سریع هنگام آشپزی</p>
    </div>
    <div class="banner-count-badge">
        <?= fa_num(count($favorites)) ?> دستور ذخیره شده
    </div>
</section>

<section class="recipe-rows-list">
    <?php if (empty($favorites)): ?>
        <div class="empty-state">
            <h2>لیست علاقه‌مندی‌های شما خالی است</h2>
            <p>در صفحه هر غذا می‌توانید دکمه «افزودن به علاقه‌مندی‌ها» را بزنید تا اینجا نمایش داده شود.</p>
            <a href="category.php" class="btn btn-primary">مشاهده دستورهای پخت</a>
        </div>
    <?php else: ?>
        <?php foreach ($favorites as $recipe): ?>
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
                    </div>
                </div>
                <div class="recipe-row-actions">
                    <a href="recipe.php?id=<?= (int)$recipe['id'] ?>" class="btn btn-primary">مشاهده دستور</a>
                    <form method="post" action="favorites.php">
                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="remove_recipe_id" value="<?= (int)$recipe['id'] ?>">
                        <button type="submit" class="btn btn-outline-dark">حذف از علاقه‌مندی‌ها</button>
                    </form>
                </div>
            </article>
        <?php endforeach; ?>
    <?php endif; ?>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
