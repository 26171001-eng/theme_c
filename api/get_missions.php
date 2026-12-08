<?php
require_once 'db.php';

$userId = (int)($_GET['user_id'] ?? 1);

try {
    // ユーザー情報取得
    $stmt = $pdo->prepare('SELECT id, username, gold FROM users WHERE id = ?');
    $stmt->execute([$userId]);
    $user = $stmt->fetch();

    if (!$user) {
        http_response_code(404);
        echo json_encode(['status' => 'error', 'message' => 'ユーザーが見つかりません'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // ミッション一覧と本日の進捗を結合して取得
    $sql = '
        SELECT
            m.id AS mission_id,
            m.title,
            m.target_count,
            m.reward_gold,
            COALESCE(um.progress_count, 0) AS progress_count,
            COALESCE(um.is_claimed, 0) AS is_claimed,
            CASE
                WHEN COALESCE(um.progress_count, 0) >= m.target_count THEN 1
                ELSE 0
            END AS is_completed
        FROM missions m
        LEFT JOIN user_missions um
            ON m.id = um.mission_id
            AND um.user_id = ?
            AND um.mission_date = CURDATE()
        ORDER BY m.id ASC
    ';
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$userId]);
    $missions = $stmt->fetchAll();

    echo json_encode([
        'status' => 'ok',
        'user' => [
            'id' => (int)$user['id'],
            'username' => $user['username'],
            'gold' => (int)$user['gold']
        ],
        'missions' => $missions
    ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}