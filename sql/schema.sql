CREATE DATABASE IF NOT EXISTS theme_c_login_mission DEFAULT CHARACTER SET utf8mb4;
USE theme_c_login_mission;

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL,
    gold INT NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS login_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    login_date DATE NOT NULL,
    bonus_gold INT NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_user_login_date (user_id, login_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS missions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(100) NOT NULL,
    target_count INT NOT NULL,
    reward_gold INT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS user_missions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    mission_id INT NOT NULL,
    mission_date DATE NOT NULL,
    progress_count INT NOT NULL DEFAULT 0,
    is_claimed TINYINT(1) NOT NULL DEFAULT 0,
    claimed_at DATETIME NULL,
    UNIQUE KEY uq_user_mission_date (user_id, mission_id, mission_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT IGNORE INTO users (id, username, gold) VALUES
(1, '江戸川コナン', 1000),
(2, '灰原哀', 1500);

INSERT IGNORE INTO missions (id, title, target_count, reward_gold) VALUES
(1, 'ゲームにログインする', 1, 100),
(2, 'ステージを3回クリアする', 3, 200),
(3, 'フレンドに挨拶を送る', 1, 150);

INSERT IGNORE INTO user_missions (user_id, mission_id, mission_date, progress_count, is_claimed) VALUES
(1, 1, CURDATE(), 1, 0),
(1, 2, CURDATE(), 2, 0),
(1, 3, CURDATE(), 1, 0),
(2, 1, CURDATE(), 1, 0),
(2, 2, CURDATE(), 2, 0),
(2, 3, CURDATE(), 1, 0);