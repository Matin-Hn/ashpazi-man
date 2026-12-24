<?php
// توابع کمکی سایت

function e(?string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function asset_url(string $path): string
{
    if (preg_match('#^(?:[a-z][a-z0-9+.-]*:|//)#i', $path)) {
        return $path;
    }

    $path = ltrim($path, '/');
    // Keep images working for databases seeded before the filename was corrected.
    if ($path === 'assets/images/recipes/zereshk-final.png') {
        $path = 'assets/images/recipes/zereshk-final.jpg';
    }

    // Entry scripts live at the app root, even when the URL continues with PATH_INFO.
    $scriptDirectory = dirname($_SERVER['SCRIPT_NAME'] ?? '/index.php');
    return rtrim($scriptDirectory, '/') . '/' . $path;
}

function fa_num($value): string
{
    $en = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9', '.'];
    $fa = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹', '٫'];
    return str_replace($en, $fa, (string)$value);
}

function format_duration(int $minutes): string
{
    if ($minutes <= 0) {
        return 'بدون نیاز به پخت';
    }
    if ($minutes < 60) {
        return fa_num($minutes) . ' دقیقه';
    }
    $hours = intdiv($minutes, 60);
    $mins = $minutes % 60;
    if ($mins === 0) {
        return fa_num($hours) . ' ساعت';
    }
    return fa_num($hours) . ' ساعت و ' . fa_num($mins) . ' دقیقه';
}

function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

function set_flash(string $type, string $message): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function get_flash(): ?array
{
    if (!empty($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf(): bool
{
    $token = $_POST['csrf_token'] ?? '';
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], (string)$token);
}

function make_slug(string $text): string
{
    $text = trim($text);
    $text = preg_replace('/[^\p{L}\p{N}\s-]+/u', '', $text);
    $text = preg_replace('/[\s_]+/u', '-', $text);
    $text = trim($text, '-');
    if ($text === '') {
        $text = 'recipe-' . time();
    }
    return mb_strtolower($text, 'UTF-8') . '-' . substr(md5((string)microtime(true)), 0, 5);
}

function get_nav_categories(?PDO $pdo): array
{
    if (!$pdo) {
        return [];
    }
    $rows = $pdo->query("SELECT * FROM categories ORDER BY sort_order ASC, id ASC")->fetchAll();
    $parents = [];
    $children = [];
    foreach ($rows as $row) {
        if ($row['parent_id'] === null) {
            $row['children'] = [];
            $parents[$row['id']] = $row;
        } else {
            $children[$row['parent_id']][] = $row;
        }
    }
    foreach ($children as $pid => $subs) {
        if (isset($parents[$pid])) {
            $parents[$pid]['children'] = $subs;
        }
    }
    return array_values($parents);
}

function get_recipe_cover(PDO $pdo, int $recipeId): string
{
    $stmt = $pdo->prepare("SELECT image_path FROM recipe_images WHERE recipe_id = ? ORDER BY FIELD(image_type, 'final', 'ingredients', 'step'), sort_order ASC LIMIT 1");
    $stmt->execute([$recipeId]);
    $path = $stmt->fetchColumn();
    return $path ?: 'assets/images/recipes/ghormeh-final.jpg';
}

function render_stars_html(float $avg): string
{
    $rounded = (int) round($avg);
    $html = '<span class="stars-display" aria-label="امتیاز ' . e(fa_num(number_format($avg, 1))) . ' از ۵">';
    for ($i = 1; $i <= 5; $i++) {
        $html .= ($i <= $rounded) ? '<span class="star-filled">★</span>' : '<span class="star-empty">☆</span>';
    }
    $html .= '</span>';
    return $html;
}

function safe_redirect_target(?string $target, string $fallback = 'index.php'): string
{
    if (!$target) {
        return $fallback;
    }
    $target = trim($target);
    if (preg_match('/^https?:\/\//i', $target) || str_starts_with($target, '//')) {
        return $fallback;
    }
    return $target;
}
