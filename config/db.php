<?php
// تنظیمات اتصال به دیتابیس MySQL

define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'ashpazi_man');
define('DB_USER', 'root');
define('DB_PASS', '');

$pdo = null;
$dbError = null;

try {
    $dsnNoDb = 'mysql:host=' . DB_HOST . ';charset=utf8mb4';
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
        PDO::ATTR_TIMEOUT            => 2,
    ];

    $pdoInit = new PDO($dsnNoDb, DB_USER, DB_PASS, $options);

    // ساخت خودکار دیتابیس در اولین اجرا
    $stmt = $pdoInit->query("SHOW DATABASES LIKE " . $pdoInit->quote(DB_NAME));
    $dbExists = (bool) $stmt->fetchColumn();

    if (!$dbExists) {
        $sqlFile = dirname(__DIR__) . '/database.sql';
        if (file_exists($sqlFile)) {
            $sql = file_get_contents($sqlFile);
            $pdoInit->exec($sql);
        } else {
            $pdoInit->exec("CREATE DATABASE IF NOT EXISTS `" . DB_NAME . "` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        }
    }

    $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);

    $tableCheck = $pdo->query("SHOW TABLES LIKE 'users'")->fetchColumn();
    if (!$tableCheck) {
        $sqlFile = dirname(__DIR__) . '/database.sql';
        if (file_exists($sqlFile)) {
            $pdo->exec(file_get_contents($sqlFile));
        }
    }
} catch (PDOException $e) {
    $dbError = 'اتصال به پایگاه داده MySQL برقرار نشد. لطفاً سرویس MySQL را در XAMPP فعال کرده و صفحه را تازه کنید.';
}
