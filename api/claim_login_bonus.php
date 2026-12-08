<?php
require_once 'db.php';

// GETまたはPOST(JSON/フォーム)からuser_idを取得（未指定時は1）
$input = json_decode(file_get_contents('php://input'), true);
$userId = (int)($input['user_id'] ?? $_POST['user_id'] ?? $_GET['user_id'] ?? 1);
$bonusGold = 200; // 本日のログインボーナス額

try {
    $pdo->beginTransaction();

    // 1. ユーザー存在確認（行ロック）
    $stmt = $pdo->prepare('SELECT id, username, gold FROM users WHERE id = ? FOR UPDATE');
    $stmt->execute([$userId]);
    $user = $stmt->fetch();

    if (!$user) {
        $pdo->rollBack();
        http_response_code(404);
        echo json_encode(['status' => 'error', 'message' => 'ユーザーが見つかりません'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // 2. ログイン履歴を追加（同日2回目はUNIQUE制約でPDOExceptionが発生する）
    $stmt = $pdo->prepare('INSERT INTO login_logs (user_id, login_date, bonus_gold) VALUES (?, CURDATE(), ?)');
    $stmt->execute([$userId, $bonusGold]);

    // 3. ユーザーの所持ゴールドを加算
    $stmt = $pdo->prepare('UPDATE users SET gold = gold + ? WHERE id = ?');
    $stmt->execute([$bonusGold, $userId]);

    $pdo->commit();

    echo json_encode([
        'status' => 'ok',
        'message' => '本日のログインボーナスを受け取りました！',
        'user_id' => $userId,
        'username' => $user['username'],
        'bonus_gold' => $bonusGold,
        'current_gold' => (int)$user['gold'] + $bonusGold
    ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);

} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    // SQLSTATE 23000 = UNIQUE制約違反（本日すでに受取済み）
    if ($e->getCode() === '23000') {
        http_response_code(409);
        echo json_encode([
            'status' => 'already_claimed',
            'message' => '本日のログインボーナスはすでに受け取り済みです。'
        ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    } else {
        http_response_code(500);
        echo json_encode([
            'status' => 'error',
            'message' => 'システムエラーが発生しました: ' . $e->getMessage()
        ], JSON_UNESCAPED_UNICODE);
    }
}