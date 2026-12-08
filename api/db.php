<?php
header('Content-Type: application/json; charset=utf-8');

$host = 'localhost';
$dbname = 'theme_c_login_mission';
$user = 'root';
$pass = ''; // XAMPPの初期設定は空文字

try {
    $dsn = "mysql:host={$host};dbname={$dbname};charset=utf8mb4";
    $pdo = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'message' => 'データベース接続に失敗しました: ' . $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
    exit;
}