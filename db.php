<?php
$host = getenv('DB_HOST') ?: "localhost";
$db   = getenv('DB_NAME') ?: "vokabeltrainer_jp";
$user = getenv('DB_USER') ?: "root";  // MySQLユーザー
$pass = getenv('DB_PASS') ?: "";      // MySQLパスワード
$charset = getenv('DB_CHARSET') ?: "utf8mb4";

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (PDOException $e) {
    die("データベース接続に失敗しました: " . $e->getMessage());
}


?>
