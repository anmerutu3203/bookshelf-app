# BookShelf 書籍レビューアプリ

## 概要

書籍を登録し、レビューや評価を共有するための Web アプリケーションです。Blade とセッション認証による Web 画面に加えて、外部アプリケーション向けの公開 API（JSON）を備えています。

| 分類 | 機能 |
|---|---|
| 認証 | 会員登録、ログイン、ログアウト（Laravel Fortify） |
| 書籍 | 一覧、詳細、登録、編集、削除（編集・削除は登録者のみ） |
| 検索 | キーワード検索、ジャンルでの絞り込み、並び替え |
| ISBN 検索 | Google Books API から書籍情報を取得し、フォームに自動入力 |
| レビュー | 投稿、編集、削除（編集・削除は投稿者のみ）、いいね |
| ジャンル | 一覧、詳細、登録、編集、削除（書籍が紐付く場合は削除不可） |
| お気に入り | 追加、解除、一覧 |
| ランキング | 平均評価の TOP10 |
| マイ読書レポート | レビュー数・読了冊数・平均評価、評価分布、高評価 TOP5、ジャンル別 TOP5 |
| 読書計画 | 一覧、作成、期日変更、読了、削除（所有者のみ） |
| 通知 | 通知一覧、既読化、期日の3日前・当日・3日後のリマインダー |
| 日次バッチ | 期日を過ぎた計画の自動失効、リマインダー通知の送信 |
| 公開 API | 書籍の CRUD（登録・更新・削除は Sanctum のトークン認証） |

## 開発環境 URL

- アプリケーション: http://localhost
- phpMyAdmin: http://localhost:8080

## 使用技術

| 分類 | 技術 |
|---|---|
| 言語 | PHP 8.5 |
| フレームワーク | Laravel 10.x |
| 認証 | Laravel Fortify（Web）、Laravel Sanctum（API） |
| データベース | MySQL 8.4 |
| フロントエンド | Blade、Vite、Tailwind CSS 3.4、@tailwindcss/forms、Alpine.js |
| 開発環境 | Docker、Laravel Sail、phpMyAdmin |
| テスト・整形 | PHPUnit、Laravel Pint |
| 外部 API | Google Books API |

## 環境構築手順

Docker（Docker Desktop など）と Git が必要です。Windows の場合は WSL2 上で実行してください。80・3306・5173・8080 番ポートを使うため、ほかのアプリが使用していないことを確認してください。

1. リポジトリをクローンします。

   ```bash
   git clone https://github.com/anmerutu3203/bookshelf-app.git
   cd bookshelf-app
   ```

2. `.env` を作成します。DB の接続設定は `.env.example` に記載済みのため、変更は不要です。

   ```bash
   cp .env.example .env
   ```

3. PHP の依存パッケージをインストールします。

   ```bash
   docker run --rm \
       -u "$(id -u):$(id -g)" \
       -v "$(pwd):/var/www/html" \
       -w /var/www/html \
       laravelsail/php84-composer:latest \
       composer install --ignore-platform-reqs
   ```

4. コンテナを起動します。初回はイメージのビルドに数分かかります。

   ```bash
   ./vendor/bin/sail up -d
   ```

5. アプリケーションキーを生成します。

   ```bash
   ./vendor/bin/sail artisan key:generate
   ```

6. テーブルを作成し、初期データを投入します。`Connection refused` と表示された場合は、MySQL の起動を30秒ほど待ってから再度実行してください。

   ```bash
   ./vendor/bin/sail artisan migrate:fresh --seed
   ```

7. フロントエンドのパッケージをインストールし、Vite を起動します。`npm run dev` は、画面を確認している間は起動したままにしてください。

   ```bash
   ./vendor/bin/sail npm install
   ./vendor/bin/sail npm run dev
   ```

8. http://localhost を開きます。

### Google Books API キー（ISBN 検索を使う場合）

[Google Cloud Console](https://console.cloud.google.com/) で Books API を有効にして API キーを発行し、`.env` に設定します。未設定でも動作しますが、リクエスト数の制限により取得に失敗することがあります。

```env
GOOGLE_BOOKS_API_KEY=発行したAPIキー
```

### ログイン用アカウント

パスワードはすべて `password` です。

| 名前 | メールアドレス |
|---|---|
| 山田太郎 | yamada@example.com |
| 鈴木花子 | suzuki@example.com |
| 田中一郎 | tanaka@example.com |
| 佐藤美咲 | sato@example.com |
| 高橋健太 | takahashi@example.com |

### 日次バッチ

毎日 9:00（日本時間）に、期日を過ぎた読書計画の失効とリマインダー通知の送信を行います。

```bash
./vendor/bin/sail artisan reading-plans:process  # 手動で実行する
./vendor/bin/sail artisan schedule:work          # スケジューラーを起動する
```

### テストとコード整形

テストには `testing` データベースを使うため、開発用のデータには影響しません。

```bash
./vendor/bin/sail artisan test             # テスト
./vendor/bin/sail artisan test --coverage  # カバレッジを表示
./vendor/bin/sail bin pint --test          # コード整形の確認
```

## ER図

```mermaid
erDiagram
    users ||--o{ books : "登録する"
    users ||--o{ reviews : "投稿する"
    users ||--o{ favorites : ""
    users ||--o{ review_likes : ""
    books ||--o{ book_genre : ""
    genres ||--o{ book_genre : ""
    books ||--o{ reviews : ""
    books ||--o{ favorites : ""
    reviews ||--o{ review_likes : ""
    users ||--o{ reading_plans : "計画する"
    books ||--o{ reading_plans : ""
    users ||--o{ notifications : "受け取る"

    users {
        bigint id PK
        varchar name
        varchar email UK
        timestamp email_verified_at
        varchar password
        varchar remember_token
        timestamp created_at
        timestamp updated_at
    }
    books {
        bigint id PK
        bigint user_id FK
        varchar title
        varchar author
        varchar isbn UK
        date published_date
        text description
        varchar image_url
        timestamp created_at
        timestamp updated_at
    }
    genres {
        bigint id PK
        varchar name UK
        timestamp created_at
        timestamp updated_at
    }
    book_genre {
        bigint id PK
        bigint book_id FK
        bigint genre_id FK
        timestamp created_at
        timestamp updated_at
    }
    reviews {
        bigint id PK
        bigint user_id FK
        bigint book_id FK
        tinyint rating
        text comment
        timestamp created_at
        timestamp updated_at
    }
    favorites {
        bigint id PK
        bigint user_id FK
        bigint book_id FK
        timestamp created_at
        timestamp updated_at
    }
    review_likes {
        bigint id PK
        bigint user_id FK
        bigint review_id FK
        timestamp created_at
        timestamp updated_at
    }
    reading_plans {
        bigint id PK
        bigint user_id FK
        bigint book_id FK
        date target_date
        varchar status
        timestamp completed_at
        timestamp created_at
        timestamp updated_at
    }
    notifications {
        uuid id PK
        varchar type
        varchar notifiable_type
        bigint notifiable_id
        text data
        timestamp read_at
        timestamp created_at
        timestamp updated_at
    }
```

`notifications` は Laravel 標準の通知テーブルです。宛先はポリモーフィック（`notifiable_type`・`notifiable_id`）のため、外部キー制約はありません。ほかに、Laravel 標準の `password_reset_tokens`・`personal_access_tokens`・`failed_jobs` があります。

## API エンドポイント一覧

| メソッド | パス | 概要 | 認証 | 成功時 |
|---|---|---|---|---|
| GET | `/api/v1/books` | 書籍一覧（検索・ページネーション） | 不要 | 200 |
| GET | `/api/v1/books/{book}` | 書籍詳細（ジャンル・レビューを含む） | 不要 | 200 |
| POST | `/api/v1/books` | 書籍登録 | Bearer トークン | 201 |
| PUT | `/api/v1/books/{book}` | 書籍更新 | Bearer トークン（登録者のみ） | 200 |
| DELETE | `/api/v1/books/{book}` | 書籍削除 | Bearer トークン（登録者のみ） | 204 |
| POST | `/api/v1/tokens` | トークン発行 | 不要（メールアドレスとパスワードを送信） | 201 |
| DELETE | `/api/v1/tokens` | トークン破棄 | Bearer トークン | 204 |

書籍一覧のクエリパラメータ（すべて任意）

| パラメータ | 内容 |
|---|---|
| `keyword` | タイトルか著者の部分一致 |
| `genre_id` | ジャンル ID |
| `page` | ページ番号 |
| `per_page` | 1ページあたりの件数（1〜100、既定は20） |

エラー時のステータスコード

| コード | 内容 |
|---|---|
| 401 | 未認証（トークンがない、または無効） |
| 403 | 権限がない（他のユーザーが登録した書籍の更新・削除） |
| 404 | 書籍が存在しない |
| 422 | 入力エラー（日本語のメッセージを返す） |

トークンの発行と使用例

```bash
curl -X POST http://localhost/api/v1/tokens \
    -H "Content-Type: application/json" -H "Accept: application/json" \
    -d '{"email": "yamada@example.com", "password": "password"}'

curl -X POST http://localhost/api/v1/books \
    -H "Authorization: Bearer 発行されたトークン" \
    -H "Content-Type: application/json" -H "Accept: application/json" \
    -d '{"title": "サンプル書籍", "author": "著者名", "isbn": "9780000000001", "published_date": "2026-01-01", "genres": [1]}'
```

## 作成者

池田駿汰
