<?php
require_once __DIR__ . '/includes/auth.php';
require_admin();

$tab = $_GET['tab'] ?? 'recipes';
if (!in_array($tab, ['recipes', 'add_recipe', 'comments', 'surveys', 'messages'], true)) {
    $tab = 'recipes';
}

function handle_image_upload(string $fieldName, string $fallbackPath): string
{
    if (empty($_FILES[$fieldName]['name']) || ($_FILES[$fieldName]['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return $fallbackPath;
    }
    $ext = strtolower(pathinfo($_FILES[$fieldName]['name'], PATHINFO_EXTENSION));
    $allowed = ['jpg', 'jpeg', 'png', 'webp', 'svg'];
    if (!in_array($ext, $allowed, true)) {
        return $fallbackPath;
    }
    $uploadDir = __DIR__ . '/uploads';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }
    $fileName = uniqid('dish_', true) . '.' . $ext;
    $dest = $uploadDir . '/' . $fileName;
    if (move_uploaded_file($_FILES[$fieldName]['tmp_name'], $dest)) {
        return 'uploads/' . $fileName;
    }
    return $fallbackPath;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && $pdo instanceof PDO) {
    if (!verify_csrf()) {
        set_flash('error', 'خطای امنیتی فرم.');
        redirect('admin.php?tab=' . urlencode($tab));
    }

    $action = $_POST['action'] ?? '';

    if ($action === 'add_recipe') {
        $title = trim($_POST['title'] ?? '');
        $catId = (int)($_POST['category_id'] ?? 0);
        $shortDesc = trim($_POST['short_description'] ?? '');
        $prepTime = max(0, (int)($_POST['prep_time'] ?? 15));
        $cookTime = max(0, (int)($_POST['cook_time'] ?? 30));
        $servings = max(1, (int)($_POST['servings'] ?? 4));
        $difficulty = $_POST['difficulty'] ?? 'متوسط';
        $calories = trim($_POST['calories'] ?? '');
        $tips = trim($_POST['cooking_tips'] ?? '');
        $isFeatured = !empty($_POST['is_featured']) ? 1 : 0;
        $ingredientsRaw = trim($_POST['ingredients_text'] ?? '');
        $stepsRaw = trim($_POST['steps_text'] ?? '');

        if ($title === '' || $catId <= 0 || $shortDesc === '') {
            set_flash('error', 'لطفاً عنوان غذا، دسته‌بندی و توضیح کوتاه را وارد کنید.');
            redirect('admin.php?tab=add_recipe');
        }

        $slug = make_slug($title);
        $stmt = $pdo->prepare("
            INSERT INTO recipes (category_id, user_id, title, slug, short_description, prep_time, cook_time, servings, difficulty, calories, cooking_tips, is_featured)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $catId,
            current_user()['id'],
            $title,
            $slug,
            $shortDesc,
            $prepTime,
            $cookTime,
            $servings,
            in_array($difficulty, ['آسان', 'متوسط', 'سخت'], true) ? $difficulty : 'متوسط',
            $calories !== '' ? $calories : null,
            $tips !== '' ? $tips : null,
            $isFeatured,
        ]);
        $newRecipeId = (int)$pdo->lastInsertId();

        // تصاویر پیش‌فرض در صورت آپلود نشدن
        $finalImg = handle_image_upload('final_image', 'assets/images/recipes/ghormeh-final.jpg');
        $ingImg = handle_image_upload('ingredients_image', 'assets/images/recipes/ghormeh-ingredients.jpg');
        $stepImg = handle_image_upload('step_image', 'assets/images/recipes/ghormeh-step1.jpg');

        $imgStmt = $pdo->prepare("INSERT INTO recipe_images (recipe_id, image_type, image_path, title, alt_text, sort_order) VALUES (?, ?, ?, ?, ?, ?)");
        $imgStmt->execute([$newRecipeId, 'final', $finalImg, 'تصویر غذای نهایی: ' . $title, 'نمایی از غذای آماده ' . $title, 1]);
        $imgStmt->execute([$newRecipeId, 'ingredients', $ingImg, 'تصویر یک‌جای مواد اولیه ' . $title, 'مواد اولیه موردنیاز برای ' . $title, 2]);
        $imgStmt->execute([$newRecipeId, 'step', $stepImg, 'تصویر مراحل پخت ' . $title, 'آماده‌سازی و پخت ' . $title, 3]);

        // ثبت مواد اولیه
        $lines = array_filter(array_map('trim', explode("\n", $ingredientsRaw)));
        $ingInsert = $pdo->prepare("INSERT INTO ingredients (recipe_id, item_name, amount, sort_order) VALUES (?, ?, ?, ?)");
        foreach ($lines as $idx => $line) {
            $parts = explode('|', $line, 2);
            $itemName = trim($parts[0]);
            $amount = isset($parts[1]) ? trim($parts[1]) : 'به میزان لازم';
            if ($itemName !== '') {
                $ingInsert->execute([$newRecipeId, $itemName, $amount, $idx + 1]);
            }
        }

        // ثبت مراحل پخت
        $stepLines = array_filter(array_map('trim', explode("\n", $stepsRaw)));
        $stepInsert = $pdo->prepare("INSERT INTO recipe_steps (recipe_id, step_number, title, instruction, image_path) VALUES (?, ?, ?, ?, ?)");
        foreach ($stepLines as $idx => $sLine) {
            $stepNum = $idx + 1;
            $stepInsert->execute([
                $newRecipeId,
                $stepNum,
                'مرحله ' . fa_num($stepNum),
                $sLine,
                $idx === 0 ? $stepImg : null,
            ]);
        }

        set_flash('success', 'دستور پخت جدید با موفقیت ثبت شد.');
        redirect('recipe.php?id=' . $newRecipeId);
    } elseif ($action === 'delete_recipe') {
        $rid = (int)($_POST['recipe_id'] ?? 0);
        if ($rid > 0) {
            $pdo->prepare("DELETE FROM recipes WHERE id = ?")->execute([$rid]);
            set_flash('info', 'دستور پخت حذف شد.');
        }
        redirect('admin.php?tab=recipes');
    } elseif ($action === 'toggle_comment_status') {
        $cid = (int)($_POST['comment_id'] ?? 0);
        $newStatus = $_POST['new_status'] === 'hidden' ? 'hidden' : 'approved';
        $pdo->prepare("UPDATE comments SET status = ?, is_reported = 0 WHERE id = ?")->execute([$newStatus, $cid]);
        set_flash('success', 'وضعیت دیدگاه به‌روزرسانی شد.');
        redirect('admin.php?tab=comments');
    } elseif ($action === 'delete_comment') {
        $cid = (int)($_POST['comment_id'] ?? 0);
        $pdo->prepare("DELETE FROM comments WHERE id = ?")->execute([$cid]);
        set_flash('info', 'دیدگاه حذف شد.');
        redirect('admin.php?tab=comments');
    } elseif ($action === 'mark_message_read') {
        $mid = (int)($_POST['message_id'] ?? 0);
        $pdo->prepare("UPDATE contact_messages SET is_read = 1 WHERE id = ?")->execute([$mid]);
        set_flash('success', 'پیام به عنوان خوانده‌شده علامت‌گذاری شد.');
        redirect('admin.php?tab=messages');
    }
}

$counts = ['recipes' => 0, 'users' => 0, 'comments' => 0, 'reported' => 0, 'surveys' => 0, 'messages' => 0];
$mainCats = [];
$recipesList = [];
$commentsList = [];
$surveysList = [];
$messagesList = [];

if ($pdo instanceof PDO) {
    $counts['recipes'] = (int)$pdo->query("SELECT COUNT(*) FROM recipes")->fetchColumn();
    $counts['users'] = (int)$pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
    $counts['comments'] = (int)$pdo->query("SELECT COUNT(*) FROM comments")->fetchColumn();
    $counts['reported'] = (int)$pdo->query("SELECT COUNT(*) FROM comments WHERE is_reported = 1")->fetchColumn();
    $counts['surveys'] = (int)$pdo->query("SELECT COUNT(*) FROM survey_answers")->fetchColumn();
    $counts['messages'] = (int)$pdo->query("SELECT COUNT(*) FROM contact_messages WHERE is_read = 0")->fetchColumn();

    $mainCats = $pdo->query("SELECT * FROM categories WHERE parent_id IS NULL ORDER BY sort_order ASC")->fetchAll();

    if ($tab === 'recipes') {
        $recipesList = $pdo->query("
            SELECT r.*, c.name AS category_name,
                   (SELECT COUNT(*) FROM comments cm WHERE cm.recipe_id = r.id) AS comment_count
            FROM recipes r
            JOIN categories c ON c.id = r.category_id
            ORDER BY r.id DESC
        ")->fetchAll();
    } elseif ($tab === 'comments') {
        $commentsList = $pdo->query("
            SELECT cm.*, u.full_name, r.title AS recipe_title
            FROM comments cm
            JOIN users u ON u.id = cm.user_id
            JOIN recipes r ON r.id = cm.recipe_id
            ORDER BY cm.is_reported DESC, cm.created_at DESC
        ")->fetchAll();
    } elseif ($tab === 'surveys') {
        $surveysList = $pdo->query("
            SELECT sv.*, u.full_name
            FROM survey_answers sv
            LEFT JOIN users u ON u.id = sv.user_id
            ORDER BY sv.created_at DESC
        ")->fetchAll();
    } elseif ($tab === 'messages') {
        $messagesList = $pdo->query("SELECT * FROM contact_messages ORDER BY is_read ASC, created_at DESC")->fetchAll();
    }
}

$pageTitle = 'پنل مدیریت | آشپزی من';
require_once __DIR__ . '/includes/header.php';
?>

<section class="page-banner">
    <div>
        <span class="page-kicker">پنل مدیریت</span>
        <h1>مدیریت وب‌سایت «آشپزی من»</h1>
        <p>ثبت و مدیریت دستورهای پخت، بررسی دیدگاه‌های گزارش‌شده، مشاهده پاسخ‌های نظرسنجی و پیام‌های کاربران</p>
    </div>
</section>

<!-- آمار کلی -->
<section class="admin-stats-grid">
    <div class="stat-card">
        <span class="stat-label">تعداد غذاها</span>
        <strong><?= fa_num($counts['recipes']) ?></strong>
    </div>
    <div class="stat-card">
        <span class="stat-label">کاربران عضو</span>
        <strong><?= fa_num($counts['users']) ?></strong>
    </div>
    <div class="stat-card">
        <span class="stat-label">دیدگاه‌ها (گزارش‌شده: <?= fa_num($counts['reported']) ?>)</span>
        <strong><?= fa_num($counts['comments']) ?></strong>
    </div>
    <div class="stat-card">
        <span class="stat-label">پاسخ‌های نظرسنجی</span>
        <strong><?= fa_num($counts['surveys']) ?></strong>
    </div>
</section>

<!-- تب‌های پنل مدیر -->
<nav class="admin-tabs" aria-label="بخش‌های پنل مدیریت">
    <a href="admin.php?tab=recipes" class="admin-tab <?= $tab === 'recipes' ? 'active' : '' ?>">مدیریت غذاها</a>
    <a href="admin.php?tab=add_recipe" class="admin-tab <?= $tab === 'add_recipe' ? 'active' : '' ?>">+ ثبت غذای جدید</a>
    <a href="admin.php?tab=comments" class="admin-tab <?= $tab === 'comments' ? 'active' : '' ?>">مدیریت دیدگاه‌ها (<?= fa_num($counts['reported']) ?> گزارش)</a>
    <a href="admin.php?tab=surveys" class="admin-tab <?= $tab === 'surveys' ? 'active' : '' ?>">نتایج نظرسنجی</a>
    <a href="admin.php?tab=messages" class="admin-tab <?= $tab === 'messages' ? 'active' : '' ?>">پیام‌های تماس با ما (<?= fa_num($counts['messages']) ?> جدید)</a>
</nav>

<section class="admin-panel-card">
    <?php if ($tab === 'recipes'): ?>
        <div class="admin-section-head">
            <h2>فهرست دستورهای پخت</h2>
            <a href="admin.php?tab=add_recipe" class="btn btn-primary btn-sm">+ افزودن غذای جدید</a>
        </div>
        <div class="table-responsive">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>شناسه</th>
                        <th>نام غذا</th>
                        <th>دسته‌بندی</th>
                        <th>زمان کل</th>
                        <th>بازدید</th>
                        <th>دیدگاه</th>
                        <th>عملیات</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recipesList as $r): ?>
                        <tr>
                            <td><?= fa_num((int)$r['id']) ?></td>
                            <td><a href="recipe.php?id=<?= (int)$r['id'] ?>"><strong><?= e($r['title']) ?></strong></a></td>
                            <td><?= e($r['category_name']) ?></td>
                            <td><?= e(format_duration((int)$r['prep_time'] + (int)$r['cook_time'])) ?></td>
                            <td><?= fa_num((int)$r['views_count']) ?></td>
                            <td><?= fa_num((int)$r['comment_count']) ?></td>
                            <td class="table-actions">
                                <a href="recipe.php?id=<?= (int)$r['id'] ?>" class="btn btn-outline-dark btn-xs">مشاهده</a>
                                <form method="post" action="admin.php?tab=recipes" class="inline-form">
                                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                    <input type="hidden" name="action" value="delete_recipe">
                                    <input type="hidden" name="recipe_id" value="<?= (int)$r['id'] ?>">
                                    <button type="submit" class="btn btn-danger btn-xs">حذف</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

    <?php elseif ($tab === 'add_recipe'): ?>
        <h2>ثبت دستور پخت جدید همراه با تصاویر سه‌گانه</h2>
        <form method="post" action="admin.php?tab=add_recipe" enctype="multipart/form-data" class="styled-form admin-form-grid">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="add_recipe">

            <div class="form-field">
                <label for="ar-title">نام غذا</label>
                <input type="text" id="ar-title" name="title" placeholder="مثلاً: ته‌چین مرغ زعفرانی" required>
            </div>

            <div class="form-field">
                <label for="ar-cat">دسته‌بندی</label>
                <select id="ar-cat" name="category_id" required>
                    <?php foreach ($mainCats as $mc): ?>
                        <option value="<?= (int)$mc['id'] ?>"><?= e($mc['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-field form-full">
                <label for="ar-desc">توضیح کوتاه</label>
                <input type="text" id="ar-desc" name="short_description" placeholder="خلاصه‌ای اشتهابرانگیز در ۱ تا ۲ خط" required>
            </div>

            <div class="form-field">
                <label for="ar-prep">زمان آماده‌سازی (دقیقه)</label>
                <input type="number" id="ar-prep" name="prep_time" value="20" min="0">
            </div>

            <div class="form-field">
                <label for="ar-cook">زمان پخت (دقیقه)</label>
                <input type="number" id="ar-cook" name="cook_time" value="45" min="0">
            </div>

            <div class="form-field">
                <label for="ar-serv">تعداد نفرات</label>
                <input type="number" id="ar-serv" name="servings" value="4" min="1">
            </div>

            <div class="form-field">
                <label for="ar-diff">درجه سختی</label>
                <select id="ar-diff" name="difficulty">
                    <option value="آسان">آسان</option>
                    <option value="متوسط" selected>متوسط</option>
                    <option value="سخت">سخت</option>
                </select>
            </div>

            <div class="form-field">
                <label for="ar-cal">ارزش غذایی (اختیاری)</label>
                <input type="text" id="ar-cal" name="calories" placeholder="مثلاً: ۴۵۰ کیلوکالری">
            </div>

            <div class="form-field">
                <label class="checkbox-label">
                    <input type="checkbox" name="is_featured" value="1" checked>
                    <span>نمایش در بخش «غذاهای منتخب» صفحه اول</span>
                </label>
            </div>

            <div class="form-field">
                <label for="ar-img1">۱. تصویر غذای نهایی</label>
                <input type="file" id="ar-img1" name="final_image" accept=".jpg,.jpeg,.png,.webp,.svg">
            </div>

            <div class="form-field">
                <label for="ar-img2">۲. تصویر یک‌جای مواد اولیه</label>
                <input type="file" id="ar-img2" name="ingredients_image" accept=".jpg,.jpeg,.png,.webp,.svg">
            </div>

            <div class="form-field form-full">
                <label for="ar-img3">۳. تصویر مراحل پخت</label>
                <input type="file" id="ar-img3" name="step_image" accept=".jpg,.jpeg,.png,.webp,.svg">
            </div>

            <div class="form-field form-full">
                <label for="ar-ing">مواد لازم (در هر خط: نام ماده | مقدار)</label>
                <textarea id="ar-ing" name="ingredients_text" rows="5" placeholder="برنج ایرانی | ۳ پیمانه&#10;زعفران دم‌کرده | ۲ قاشق غذاخوری&#10;سینه مرغ | ۴۰۰ گرم" required></textarea>
            </div>

            <div class="form-field form-full">
                <label for="ar-steps">مراحل پخت (هر مرحله در یک خط جدید)</label>
                <textarea id="ar-steps" name="steps_text" rows="5" placeholder="پیاز را خرد کرده و تفت دهید.&#10;مواد را با برنج ترکیب کرده و دم بگذارید." required></textarea>
            </div>

            <div class="form-field form-full">
                <label for="ar-tips">نکته‌های آشپزی (اختیاری)</label>
                <textarea id="ar-tips" name="cooking_tips" rows="2" placeholder="نکته‌ای برای خوش‌طعم‌تر شدن غذا..."></textarea>
            </div>

            <div class="form-full">
                <button type="submit" class="btn btn-primary">ثبت و انتشار دستور پخت</button>
            </div>
        </form>

    <?php elseif ($tab === 'comments'): ?>
        <h2>مدیریت دیدگاه‌ها و موارد گزارش‌شده</h2>
        <div class="table-responsive">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>کاربر</th>
                        <th>دستور پخت</th>
                        <th>متن دیدگاه</th>
                        <th>وضعیت</th>
                        <th>عملیات</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($commentsList as $cm): ?>
                        <tr class="<?= (int)$cm['is_reported'] === 1 ? 'row-reported' : '' ?>">
                            <td><?= e($cm['full_name']) ?></td>
                            <td><a href="recipe.php?id=<?= (int)$cm['recipe_id'] ?>"><?= e($cm['recipe_title']) ?></a></td>
                            <td>
                                <?= e($cm['comment_text']) ?>
                                <?php if ((int)$cm['is_reported'] === 1): ?>
                                    <div class="reported-label">⚑ گزارش شده: <?= e($cm['report_reason'] ?: 'نیازمند بررسی') ?></div>
                                <?php endif; ?>
                            </td>
                            <td><?= $cm['status'] === 'approved' ? 'منتشرشده' : 'مخفی' ?></td>
                            <td class="table-actions">
                                <form method="post" action="admin.php?tab=comments" class="inline-form">
                                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                    <input type="hidden" name="action" value="toggle_comment_status">
                                    <input type="hidden" name="comment_id" value="<?= (int)$cm['id'] ?>">
                                    <input type="hidden" name="new_status" value="<?= $cm['status'] === 'approved' ? 'hidden' : 'approved' ?>">
                                    <button type="submit" class="btn btn-outline-dark btn-xs">
                                        <?= $cm['status'] === 'approved' ? 'مخفی کردن' : 'تأیید و نمایش' ?>
                                    </button>
                                </form>
                                <form method="post" action="admin.php?tab=comments" class="inline-form">
                                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                    <input type="hidden" name="action" value="delete_comment">
                                    <input type="hidden" name="comment_id" value="<?= (int)$cm['id'] ?>">
                                    <button type="submit" class="btn btn-danger btn-xs">حذف</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

    <?php elseif ($tab === 'surveys'): ?>
        <h2>پاسخ‌های ثبت‌شده در فرم نظرسنجی</h2>
        <div class="table-responsive">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>کاربر</th>
                        <th>میزان رضایت</th>
                        <th>محتوای موردعلاقه</th>
                        <th>امتیاز سایت</th>
                        <th>پیشنهاد</th>
                        <th>تاریخ</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($surveysList as $sv): ?>
                        <tr>
                            <td><?= e($sv['full_name'] ?: 'مهمان') ?></td>
                            <td><span class="pill-tag"><?= e($sv['satisfaction']) ?></span></td>
                            <td><?= e($sv['favorite_content']) ?></td>
                            <td><?= render_stars_html((float)$sv['site_rating']) ?></td>
                            <td><?= e($sv['suggestion'] ?: '—') ?></td>
                            <td><?= e(fa_num(date('Y/m/d', strtotime($sv['created_at'])))) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

    <?php elseif ($tab === 'messages'): ?>
        <h2>پیام‌های دریافتی از صفحه تماس با ما</h2>
        <div class="table-responsive">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>فرستنده</th>
                        <th>ایمیل</th>
                        <th>موضوع</th>
                        <th>متن پیام</th>
                        <th>وضعیت</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($messagesList as $msg): ?>
                        <tr>
                            <td><strong><?= e($msg['full_name']) ?></strong></td>
                            <td><?= e($msg['email']) ?></td>
                            <td><?= e($msg['subject']) ?></td>
                            <td><?= e($msg['message']) ?></td>
                            <td>
                                <?php if ((int)$msg['is_read'] === 1): ?>
                                    <span class="pill-tag pill-soft">خوانده شده</span>
                                <?php else: ?>
                                    <form method="post" action="admin.php?tab=messages" class="inline-form">
                                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                        <input type="hidden" name="action" value="mark_message_read">
                                        <input type="hidden" name="message_id" value="<?= (int)$msg['id'] ?>">
                                        <button type="submit" class="btn btn-olive btn-xs">علامت خوانده‌شده</button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
