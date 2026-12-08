-- データベース作成（既存があれば削除して作り直し）
DROP DATABASE IF EXISTS theme_c_login_mission;
CREATE DATABASE theme_c_login_mission CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE theme_c_login_mission;

-- 1. ユーザーテーブル
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL,
    gold INT NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 2. ログインボーナス受取履歴テーブル
-- ★ポイント：(user_id, login_date) の UNIQUE 制約で「1日1回制限」をDBレベルで保証
CREATE TABLE login_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    login_date DATE NOT NULL,
    bonus_gold INT NOT NULL,
    claimed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_user_login_date (user_id, login_date),
    CONSTRAINT fk_login_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 3. デイリーミッションマスターテーブル
CREATE TABLE missions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(100) NOT NULL,
    target_count INT NOT NULL DEFAULT 1,
    reward_gold INT NOT NULL
) ENGINE=InnoDB;

-- 4. ユーザー別デイリーミッション進捗・受取状況テーブル
-- ★ポイント：(user_id, mission_id, mission_date) の UNIQUE 制約で同日ミッション重複を防止
CREATE TABLE user_missions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    mission_id INT NOT NULL,
    mission_date DATE NOT NULL,
    progress_count INT NOT NULL DEFAULT 0,
    is_claimed TINYINT(1) NOT NULL DEFAULT 0,
    claimed_at DATETIME NULL,
    UNIQUE KEY uq_user_mission_date (user_id, mission_id, mission_date),
    CONSTRAINT fk_um_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_um_mission FOREIGN KEY (mission_id) REFERENCES missions(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ==========================================
-- 初期テストデータ投入
-- ==========================================

-- テストユーザー（初期ゴールド 1000G）
INSERT INTO users (id, username, gold) VALUES
(1, '江戸川コナン', 1000),
(2, '灰原哀', 1500);

-- デイリーミッション定義（3種類）
INSERT INTO missions (id, title, target_count, reward_gold) VALUES
(1, 'ゲームにログインする', 1, 100),
(2, 'ステージを3回クリアする', 3, 300),
(3, 'フレンドに挨拶を送る', 1, 150);

-- 本日分（CURDATE()）のミッション進捗データ
-- ユーザー1：ミッション1は達成済み(未受取)、ミッション2は途中(2/3)、ミッション3は達成済み(未受取)
INSERT INTO user_missions (user_id, mission_id, mission_date, progress_count, is_claimed) VALUES
(1, 1, CURDATE(), 1, 0),
(1, 2, CURDATE(), 2, 0),
(1, 3, CURDATE(), 1, 0);