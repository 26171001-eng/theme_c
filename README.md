# コース①【基礎・標準】ログインボーナス ＆ デイリーミッションAPI

ソーシャルゲーム等における「1日1回のログインボーナス配布」と「デイリーミッション進捗・報酬受取」を管理するバックエンド Web API です。

## 動作確認デモ動画
以下の 3 パターンの挙動をブラウザから検証しています。
1. **正常受取（`HTTP 200`）**：初回ログインボーナス（+200G）および達成済みミッション報酬の付与
2. **二重受取ブロック（`HTTP 409`）**：同一日内の連続リクエストを検知し `already_claimed` でブロック
3. **条件未達成エラー（`HTTP 400`）**：進捗不足（2/3）のミッション報酬受取リクエストを拒否






https://github.com/user-attachments/assets/278ac570-bebd-4de3-88cd-8f0f66761929







https://github.com/user-attachments/assets/862d5ced-cb68-4962-bd99-a04010be52bc







---

## 工夫した点・頑張ったこと

1. **二重受取（多重リクエスト）を確実に防ぐ排他制御の実装**
   * 通信リトライやボタン連打による報酬の重複付与を防ぐため、DB 側では `login_logs` に `(user_id, login_date)`、`user_missions` に `(user_id, mission_id, mission_date)` の `UNIQUE` 制約を設定しました。
   * さらに PHP 側では `beginTransaction()` と `SELECT ... FOR UPDATE` による行ロックを組み合わせ、重複時は `rollBack()` のうえ `HTTP 409 Conflict` を返す設計にしました。
2. **プリペアドステートメントによる SQL インジェクション対策**
   * ユーザーIDやミッションIDなどの入力値を扱うすべての SQL クエリで `PDO::prepare()` と `execute()` を徹底し、型チェックとあわせて安全性を確保しました。
3. **クライアントが扱いやすい統一 JSON レスポンスと HTTP ステータス設計**
   * 正常系（`200`）・パラメータ不正や条件未達成（`400`）・ユーザー不在（`404`）・受取済み重複（`409`）・サーバーエラー（`500`）を明確に分け、エラー時も原因が判別できる JSON 形式で返却するようにしました。

---

## 技術スタック
* **言語 / ランタイム**: PHP 8.x
* **データベース**: MySQL (InnoDB)
* **DB接続**: PDO（プリペアドステートメント使用）
* **開発環境**: XAMPP / Visual Studio 2025

## ディレクトリ構成
```text
.
├── README.md
├── api/
│   ├── db.php                   # DB接続設定（PDO）
│   ├── claim_login_bonus.php    # ログインボーナス受取 API (POST)
│   ├── get_missions.php         # ミッション一覧・所持ゴールド取得 API (GET)
│   └── claim_mission_reward.php # ミッション報酬受取 API (POST)
└── sql/
    └── schema.sql               # データベース・テーブル定義（DDL）・初期データ
