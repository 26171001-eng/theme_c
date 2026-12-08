<?php
require_once 'db.php';

$input = json_decode(file_get_contents('php://input'), true);
$userId = (int)($input['user_id'] ?? $_POST['user_id'] ?? $_GET['user_id'] ?? 1);
$missionId = (int)($input['mission_id'] ?? $_POST['mission_id'] ?? $_GET['mission_id'] ?? 1);

try {
    $pdo->beginTransaction();

    // 1. 本日のミッション進捗と報酬情報をロックして取得
    $sql = '
        SELECT
            um.id AS user_mission_id,
            um.progress_count,
            um.is_claimed,
            m.title,
            m.target_count,
            m.reward_gold
        FROM user_missions um
        INNER JOIN missions m ON um.mission_id = m.id
        WHERE um.user_id = ? AND um.mission_id = ? AND um.mission_date = CURDATE()
        FOR UPDATE
    ';
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$userId, $missionId]);
    $row = $stmt->fetch();

    if (!$row) {
        $pdo->rollBack();
        http_response_code(404);
        echo json_encode(['status' => 'error', 'message' => '本日のミッション進捗データがありません'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ((int)$row['is_claimed'] === 1) {
        $pdo->rollBack();
        http_response_code(409);
        echo json_encode(['status' => 'already_claimed', 'message' => 'このミッション報酬はすでに受け取り済みです'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ((int)$row['progress_count'] < (int)$row['target_count']) {
        $pdo->rollBack();
        http_response_code(400);
        echo json_encode(['status' => 'not_completed', 'message' => 'ミッションの達成条件を満たしていません'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // 2. 受取済みに更新
    $stmt = $pdo->prepare('UPDATE user_missions SET is_claimed = 1, claimed_at = NOW() WHERE id = ?');
    $stmt->execute([$row['user_mission_id']]);

    // 3. ユーザーの所持ゴールドを加算
    $rewardGold = (int)$row['reward_gold'];
    $stmt = $pdo->prepare('UPDATE users SET gold = gold + ? WHERE id = ?');
    $stmt->execute([$rewardGold, $userId]);

    $pdo->commit();

    echo json_encode([
        'status' => 'ok',
        'message' => "ミッション「{$row['title']}」の報酬を受け取りました！",
        'mission_id' => $missionId,
        'reward_gold' => $rewardGold
    ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);

} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}