# COACHTECH お問い合わせフォーム

## 目次

- [概要](#概要)
    - [実装機能一覧](#実装機能一覧)
- [ER図](#er図)
- [環境構築手順](#環境構築手順)
- [プロジェクト設定](#プロジェクト設定)
- [使用技術](#使用技術)
- [APIエンドポイント一覧](#apiエンドポイント一覧)
- [懸念点・今後の改善点](#懸念点今後の改善点)

## 概要

本システムは、一般ユーザーが利用する公開用のお問い合わせフォーム、および管理者向けの管理システムです。
スクールの確認テストとして制作し、提供されたフロントエンドをベースにバックエンドの実装やAPI連携などに取り組みました。

- **一般ユーザー**: 誰でもお問い合わせを送信することが可能です。
- **管理者**: ログイン後、送信されたお問い合わせ内容の確認・検索・管理（削除等）を行います。

### 実装機能一覧

- **お問い合わせフォーム入力ページ**
    - お問い合わせフォーム表示機能
    - カテゴリ・タグ選択機能
    - 入力内容のバリデーションおよび送信機能
- **お問い合わせフォーム確認ページ**
    - 入力内容の保持・表示機能
    - お問い合わせデータの最終送信処理
    - 入力ページへの再遷移（修正）機能
- **サンクスページ**
    - 送信完了メッセージ表示機能
    - お問い合わせ入力画面への遷移
- **管理者登録画面**
    - 管理者アカウント新規登録機能
    - ログイン画面への遷移
- **ログイン画面**
    - ログイン機能
    - 管理者登録画面への遷移
- **管理画面(一覧)**
    - お問い合わせデータ一覧表示機能
    - 条件指定による詳細検索機能
    - 検索条件リセット機能
    - CSVエクスポート機能(応用)
    - お問い合わせ詳細・タグ編集ページへの遷移
- **タグ編集ページ**
    - タグ名更新機能
    - タグ削除機能
    - 管理画面への遷移
- **お問い合わせ詳細ページ**
    - お問い合わせデータ詳細表示機能
    - 該当データの削除機能
    - 管理画面への遷移
- **ログアウト**
    - セッション破棄・ログアウト機能
- **公開API**：
    - お問い合わせ一覧取得
    - お問い合わせ詳細取得
    - お問い合わせ登録
    - お問い合わせ更新
    - お問い合わせ削除

## ER図

```mermaid
erDiagram
    categories ||--o{ contacts : "has"
    contacts ||--o{ contact_tag : "has"
    tags ||--o{ contact_tag : "has"

    categories {
        bigint id PK
        varchar content
        timestamp created_at
        timestamp updated_at
    }

    contacts {
        bigint id PK
        bigint category_id FK
        varchar first_name
        varchar last_name
        tinyint gender
        varchar email
        varchar tel
        varchar address
        varchar building
        varchar detail
        timestamp created_at
        timestamp updated_at
    }

    contact_tag {
        bigint id PK
        bigint contact_id FK
        bigint tag_id FK
        timestamp created_at
        timestamp updated_at
    }

    tags {
        bigint id PK
        varchar name
        timestamp created_at
        timestamp updated_at
    }

    users {
        bigint id PK
        varchar name
        varchar email
        timestamp email_verified_at
        varchar password
        varchar remember_token
        timestamp created_at
        timestamp updated_at
    }
```

## 環境構築手順

1. **リポジトリのクローン**

    ```bash
    git clone https://github.com/kana686/contact-form-app.git [任意のディレクトリ名]
    cd [任意のディレクトリ名]
    ```

2. `.env`ファイルの作成と確認

    ```bash
    cp .env.example .env
    ```

    必要に応じて、データベース接続情報が以下と一致しているか確認してください。

    ```bash
    DB_CONNECTION=mysql
    DB_HOST=mysql
    DB_PORT=3306
    DB_DATABASE=laravel
    DB_USERNAME=sail
    DB_PASSWORD=password
    ```

3. Composerパッケージのインストール
   Dockerコンテナ経由で依存パッケージをインストールします。

    ```bash
    docker run --rm \
    -u "$(id -u):$(id -g)" \
    -v "$(pwd):/var/www/html" \
    -w /var/www/html \
    -e COMPOSER_CACHE_DIR=/tmp/composer_cache \
    composer:latest \
    composer install --ignore-platform-reqs
    ```

4. Sailの起動とエイリアス設定
   コンテナをバックグラウンドで起動します。

    ```bash
    ./vendor/bin/sail up -d
    ```

    sail コマンドだけで実行できるようエイリアスを設定すると便利です（設定後は反映のため `source` を実行するか、ターミナルを再起動してください）。

    ```bash
    # zsh の場合
    echo "alias sail='[ -f sail ] && bash sail || bash vendor/bin/sail'" >> ~/.zshrc
    source ~/.zshrc

    # bash の場合
    echo "alias sail='[ -f sail ] && bash sail || bash vendor/bin/sail'" >> ~/.bashrc
    source ~/.bashrc
    ```

    ※エイリアスを設定しない場合は、`sail` の代わりに `./vendor/bin/sail` をそのまま実行してください。

    ※`exec $SHELL` を使った場合、カレントディレクトリがホーム（`~`）に戻ることがあるため、必要に応じて `cd [任意のディレクトリ名]` でプロジェクトディレクトリに戻ってください。

    ※Apple Silicon（M1/M2/M3/M4/M5など）搭載のMacをお使いの方
    `sail up -d` 時に `no matching manifest for linux/arm64/v8` エラーが出る場合は、`compose.yaml` の `mysql` サービスに `platform: 'linux/amd64'` を追加して再起動してください。

5. アプリケーションキーの生成

    ```bash
    sail artisan key:generate
    ```

6. マイグレーションとシーディング

    ```bash
    sail artisan migrate --seed
    ```

    ※DBの状態をリセットしてやり直したい場合は`sail artisan migrate:fresh --seed`を実行してください。

7. フロントエンドのビルド・起動

    ```bash
    sail npm install
    sail npm run build
    ```

    開発時にファイル変更を監視する場合は、別ターミナルで以下を実行してください。

    ```bash
    sail npm run dev
    ```

8. テストの実行

    ```bash
    sail test
    ```

    カバレッジを確認する場合は以下を実行します。

    ```bash
    sail test --coverage
    ```

## プロジェクト設定

本プロジェクトでは、日本国内での利用を想定し `config/app.php` にて以下の設定を行っています。

- **タイムゾーン**: `Asia/Tokyo`（日本標準時）
- **言語（ロケール）**: `ja`（日本語）
- **Fakerロケール**: `ja_JP`（テストデータ生成時の日本語対応）

## 使用技術

- **PHP 8.5 / Laravel 13**: メインの開発言語とフレームワーク
- **Laravel Service Layer**: WEB・API間でのビジネスロジック共通化
- **Laravel Fortify**: バックエンドの認証ロジック（登録・ログイン・ログアウト）を担当
- **MySQL 8.4 / phpMyAdmin**: データベースと管理ツール
- **Docker / Laravel Sail**: 開発環境の構築・実行
- **Tailwind CSS / Vite / Alpine.js**: フロントエンド開発ツール
- **Laravel Pint**: コードスタイル校正
- **API Resources (JsonResource)**: APIレスポンスのデータ構造定義および変換

※ **バリデーション・エラーメッセージの日本語化**: 外部の言語パッケージは導入せず、翻訳ファイルを配置して日本語表示に対応しました。

## APIエンドポイント一覧

| HTTPメソッド | URI                        | 説明                                           | 認証 |
| :----------- | :------------------------- | :--------------------------------------------- | :--- |
| GET          | /api/v1/contacts           | お問い合わせ一覧（検索・ページネーション付き） | 不要 |
| GET          | /api/v1/contacts/{contact} | お問い合わせ詳細（カテゴリ・タグ含む）         | 不要 |
| POST         | /api/v1/contacts           | お問い合わせ新規作成                           | 不要 |
| PUT          | /api/v1/contacts/{contact} | お問い合わせ更新                               | 不要 |
| DELETE       | /api/v1/contacts/{contact} | お問い合わせ削除                               | 不要 |

## 懸念点・今後の改善点

- **認証・権限管理**: 機能実装確認フェーズの構成をベースとしているため、新規登録（`/register`）後にそのまま管理画面（`/admin`）へ遷移できる簡易的な仕様になっている。一般公開や本番運用を行う場合は、新規登録の制限や管理者ロール・権限チェックの導入が必要と考える。

- **開発用サービス・環境設定**: `compose.yaml`に phpmyadmin などの開発・検証向け定義が含まれているため、本番環境へ展開する際はサービス構成や公開範囲・アクセス制御を見直す必要がある。

- **テストの拡充**: 現状は機能テスト（Feature テスト）や基本フローの確認が中心となっているため、モデル単体テスト（Unit テスト）や異常系・境界値・API 系のテストケースを追加し、仕様変更やリファクタリング時の回帰確認をより強化する余地がある。

**開発環境URL**: http://localhost

**作成者**: 乾 華菜
