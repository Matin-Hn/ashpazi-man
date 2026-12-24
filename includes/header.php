<?php
require_once __DIR__ . '/auth.php';

$pageTitle = $pageTitle ?? 'آشپزی من | مرجع تخصصی آموزش آشپزی';
$currentPage = basename($_SERVER['PHP_SELF'] ?? 'index.php');
$navCategories = get_nav_categories($pdo ?? null);
$user = current_user();
$flash = get_flash();
$searchPrefill = trim($_GET['q'] ?? '');
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?></title>
    <link rel="stylesheet" href="<?= e(asset_url('assets/css/style.css')) ?>">
</head>
<body>

<header class="site-header">
    <div class="container header-shell">
        <input type="checkbox" id="mobile-nav-toggle" class="nav-toggle-input" aria-label="باز کردن منو">

        <div class="header-bar">
            <div class="header-right">
                <label for="mobile-nav-toggle" class="hamburger-btn" aria-label="منو">☰</label>
                <a href="index.php" class="brand-logo">
                    <span class="brand-spark">✦</span>
                    <span class="brand-text">آشپزی من</span>
                </a>
            </div>

            <nav class="main-nav" aria-label="منوی اصلی">
                <ul class="nav-list">
                    <li>
                        <a href="index.php" class="<?= $currentPage === 'index.php' ? 'active' : '' ?>">خانه</a>
                    </li>
                    <li class="has-dropdown">
                        <a href="category.php" class="<?= $currentPage === 'category.php' ? 'active' : '' ?>">دسته‌بندی غذاها ▾</a>
                        <div class="dropdown-menu">
                            <div class="dropdown-grid">
                                <?php foreach ($navCategories as $cat): ?>
                                    <div class="dropdown-group">
                                        <a href="category.php?slug=<?= e($cat['slug']) ?>" class="dropdown-parent">
                                            <span><?= e($cat['icon']) ?></span>
                                            <span><?= e($cat['name']) ?></span>
                                        </a>
                                        <?php if (!empty($cat['children'])): ?>
                                            <ul class="dropdown-sublist">
                                                <?php foreach ($cat['children'] as $sub): ?>
                                                    <li>
                                                        <a href="category.php?slug=<?= e($cat['slug']) ?>&sub=<?= e($sub['slug']) ?>">
                                                            <?= e($sub['name']) ?>
                                                        </a>
                                                    </li>
                                                <?php endforeach; ?>
                                            </ul>
                                        <?php endif; ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </li>
                    <li>
                        <a href="about.php" class="<?= $currentPage === 'about.php' ? 'active' : '' ?>">درباره ما</a>
                    </li>
                    <li>
                        <a href="contact.php" class="<?= $currentPage === 'contact.php' ? 'active' : '' ?>">تماس با ما</a>
                    </li>
                    <li>
                        <a href="survey.php" class="<?= $currentPage === 'survey.php' ? 'active' : '' ?>">نظرسنجی</a>
                    </li>
                    <li>
                        <a href="favorites.php" class="<?= $currentPage === 'favorites.php' ? 'active' : '' ?>">علاقه‌مندی‌ها</a>
                    </li>
                </ul>
            </nav>

            <form action="search.php" method="get" class="header-search" role="search">
                <input type="text" name="q" value="<?= e($searchPrefill) ?>" placeholder="جست‌وجوی غذا..." aria-label="جست‌وجوی غذا">
                <button type="submit" aria-label="جست‌وجو">🔍</button>
            </form>

            <div class="header-actions">
                <?php if ($user): ?>
                    <?php if (is_admin()): ?>
                        <a href="admin.php" class="btn-header-pill btn-admin-pill">پنل مدیر</a>
                    <?php endif; ?>
                    <a href="favorites.php" class="user-badge" title="علاقه‌مندی‌های من">
                        <span>👤</span>
                        <span><?= e($user['name']) ?></span>
                    </a>
                    <a href="logout.php" class="btn-header-pill btn-logout-pill">خروج</a>
                <?php else: ?>
                    <a href="login.php" class="btn-header-pill">ورود</a>
                    <a href="register.php" class="btn-header-outline">ثبت‌نام</a>
                <?php endif; ?>
            </div>
        </div>

        <!-- منوی موبایل -->
        <nav class="mobile-drawer" aria-label="منوی موبایل">
            <ul class="mobile-nav-list">
                <li><a href="index.php">خانه</a></li>
                <li>
                    <details>
                        <summary>دسته‌بندی غذاها</summary>
                        <ul class="mobile-sublist">
                            <li><a href="category.php">همه غذاها</a></li>
                            <?php foreach ($navCategories as $cat): ?>
                                <li>
                                    <a href="category.php?slug=<?= e($cat['slug']) ?>">
                                        <?= e($cat['icon']) ?> <?= e($cat['name']) ?>
                                    </a>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </details>
                </li>
                <li><a href="about.php">درباره ما</a></li>
                <li><a href="contact.php">تماس با ما</a></li>
                <li><a href="survey.php">نظرسنجی</a></li>
                <li><a href="favorites.php">علاقه‌مندی‌ها</a></li>
                <?php if ($user): ?>
                    <?php if (is_admin()): ?>
                        <li><a href="admin.php">پنل مدیریت</a></li>
                    <?php endif; ?>
                    <li><a href="logout.php">خروج از حساب (<?= e($user['name']) ?>)</a></li>
                <?php else: ?>
                    <li><a href="login.php">ورود به حساب</a></li>
                    <li><a href="register.php">ایجاد حساب کاربری</a></li>
                <?php endif; ?>
            </ul>
        </nav>
    </div>
</header>

<main class="main-content">
    <div class="container">
        <?php if (!empty($dbError)): ?>
            <div class="alert alert-error">
                <strong>خطای پایگاه داده:</strong> <?= e($dbError) ?>
                <br><small>راهنما: در برنامه XAMPP دکمه Start مقابل MySQL را بزنید تا پایگاه داده «ashpazi_man» به‌صورت خودکار ایجاد شود.</small>
            </div>
        <?php endif; ?>

        <?php if ($flash): ?>
            <div class="alert alert-<?= e($flash['type']) ?>">
                <?= e($flash['message']) ?>
            </div>
        <?php endif; ?>
