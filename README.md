# COACHTECH お問い合わせフォーム

## 概要

本システムは、一般ユーザーが利用する公開用のお問い合わせフォーム、および管理者向けの管理システムです。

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
- **お問合わせ詳細ページ**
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

![ER図](docs/images/er-diagram.png)

## 環境構築手順

1. Laravelプロジェクトの作成（Laravel 13.x）
   注意: curl -s "https://laravel.build/..." は最新版のLaravelをインストールするため、今回は使用しません。

    以下のDockerコマンドを実行して、Laravel 13.xを明示的に指定してプロジェクトを作成します。
    - **Laravel 13.x を指定してプロジェクトを作成**

    ```bash
    docker run --rm \
        -u "$(id -u):$(id -g)" \
        -v "$(pwd):/var/www/html" \
        -w /var/www/html \
        -e COMPOSER_CACHE_DIR=/tmp/composer_cache \
        laravelsail/php85-composer:latest \
        composer create-project laravel/laravel:^13.0
    ```

2. Laravel Sailのインストール
   プロジェクト作成後、contact-form-app ディレクトリに移動し、Laravel Sailをインストールします。
    - **プロジェクトディレクトリに移動**
      `cd contact-form-app` (クローンした場合は不要)

    - **Laravel Sailをインストール**

    ```bash
    docker run --rm \
        -u "$(id -u):$(id -g)" \
        -v "$(pwd):/var/www/html" \
        -w /var/www/html \
        -e COMPOSER_CACHE_DIR=/tmp/composer_cache \
        laravelsail/php85-composer:latest \
        composer require laravel/sail --dev
    ```

    - **Sailの設定ファイルをパブリッシュ（MySQLを選択）**

    ```bash
    docker run --rm \
        -u "$(id -u):$(id -g)" \
        -v "$(pwd):/var/www/html" \
        -w /var/www/html \
        -e COMPOSER_CACHE_DIR=/tmp/composer_cache \
        laravelsail/php85-composer:latest \
        php artisan sail:install --with=mysql
    ```

    - **※M1/M2/M3 Mac（Apple Silicon）をお使いの方**

    Apple Silicon搭載のMacでは、`sail up -d`実行時に以下のエラーが発生することがあります：

    ```
    no matching manifest for linux/arm64/v8
    ```

    解決方法: `compose.yaml`を開き、mysqlサービスに`platform: 'linux/amd64'`を追加してください。

    ```
    mysql:
        image: 'mysql/mysql-server:8.0'
        platform: 'linux/amd64'  # ← この行を追加
        ports:
    ```

3. `.env`ファイルの設定
   `.env`を作成します。

    ```bash
    cp .env.example .env
    ```

    `.env`ファイルを開き、データベース接続情報が以下と一致していることを確認します。

    ```
    DB_CONNECTION=mysql
    DB_HOST=mysql
    DB_PORT=3306
    DB_DATABASE=laravel
    DB_USERNAME=sail
    DB_PASSWORD=password
    ```

    重要: DB_HOST は localhost や 127.0.0.1 ではなく、Dockerコンテナ名である mysql を指定します。

4. フロントエンドのセットアップ（Vite & Tailwind CSS）
   本プロジェクトでは、フロントエンドのスタイリングにTailwind CSSを使用します。
    1. NPM依存パッケージのインストール

        > 重要: sail npm install を実行する前に、必ずSailコンテナが起動していることを確認してください。
        > `sail npm install`

    2. Tailwind CSSのインストール

    ```bash
    sail npm install -D tailwindcss@^3.4.0 postcss autoprefixer
    sail npm install alpinejs
    ```

    3. 設定ファイルの生成
       `sail npx tailwindcss init -p`

    4. Tailwind CSSのテンプレートパス設定
       `tailwind.config.js`を開き、以下のように設定します。

    ```
    /** @type {import("tailwindcss").Config} */
    export default {
    content: [
        "./resources/**/*.blade.php",
        "./resources/**/*.js",
        "./resources/**/*.vue",
    ],
    theme: {
        extend: {},
    },
    plugins: [],
    }
    ```

    5. 提供リポジトリのresourcesディレクトリと入れ替え
       以下のリポジトリをクローンし、resourcesディレクトリを丸ごと入れ替えます。
       git clone https://github.com/coachtech-prepared-file/Preparedblade-ConfirmationTest-ContactForm.git

        入れ替え手順:
        ① Finderでプロジェクトフォルダを開きます。
        open .
        ② プロジェクト内の`resources`フォルダを削除します。
        ③ クローンしたリポジトリ内の`resources`フォルダをプロジェクト直下にコピーします。

        ※コマンド操作に慣れている場合は`rm -rf`と`cp -r`でも可能ですが、誤削除を防ぐためFinderでの操作を推奨します。6. Vite開発サーバーの起動
        `sail npm run dev`
        注意: `sail npm run dev`は実行したままにしておく必要があります。

    6. 言語設定（日本語化）の適用（クローン後そのまま利用可）
       バリデーションメッセージなどを日本語にするための設定です。
        1. config/app.php の修正

        ```
        'timezone' => 'Asia/Tokyo',
        'locale' => 'ja',
        ```

        2. 言語ファイルの設置
           `lang/ja.json`および`lang/ja/`ディレクトリに必要な日本語定義ファイルを配置してください。

5. Fortifyのセットアップ
   管理画面の認証機能を有効にするため、Fortifyをインストール・設定します。
    1. Fortifyのインストール

    ```bash
    sail composer require laravel/fortify
    ```

    2. 設定ファイルのパブリッシュ

    ```bash
    sail artisan fortify:init
    ```

    3. Providerの登録
       `config/app.php`の`providers`配列に以下を追加します。

    ```
    App\Providers\FortifyServiceProvider::class,
    ```

6. phpMyAdminの追加
   `compose.yaml`を開き、mysql サービスの後に以下の設定を追加してください。

    `compose.yaml`に追加する内容:

    ```
        phpmyadmin:
            image: 'phpmyadmin:latest'
            ports:
                - '${FORWARD_PHPMYADMIN_PORT:-8080}:80'
            environment:
                PMA_HOST: mysql
                PMA_USER: '${DB_USERNAME}'
                PMA_PASSWORD: '${DB_PASSWORD}'
            networks:
                - sail
            depends_on:
                - mysql
    ```

7. Sailの起動とエイリアス設定
    - **Sailをバックグラウンドで起動**
      `./vendor/bin/sail up -d`

    - **エイリアスを設定して 'sail' だけでコマンドを実行できるようにする**
      `echo "alias sail='[ -f sail ] && bash sail || bash vendor/bin/sail'" >> ~/.zshrc`

    - **または bash の場合**
      `echo "alias sail='[ -f sail ] && bash sail || bash vendor/bin/sail'" >> ~/.bashrc`

    - **シェルを再起動するか、新しいターミナルを開いてエイリアスを有効にする**
      `exec $SHELL`

8. アプリケーションキーの生成
   ルートで以下のコマンドを実行する
   `sail artisan key:generate`

9. データベースのマイグレーションと初期データの投入
   以下のコマンドでテーブルを作成し、初期データを投入します。
   `sail artisan migrate --seed`

    ※既存のデータベースをリセットしたい場合は以下を実行してください。
    `sail artisan migrate:fresh --seed`

10. テスト環境のセットアップ
    1. `.phpunit.xml `の設定

    ```
    <!-- 変更前 -->
    <env name="DB_DATABASE" value="testing"/>

    <!-- 変更後 -->
    <env name="DB_CONNECTION" value="sqlite"/>   <!-- ← この行を追加 -->
    <env name="DB_DATABASE" value=":memory:"/>   <!-- ← 値を変更 -->
    ```

    修正後の <php> セクション全体

    ```
    <php>
        <env name="APP_ENV" value="testing"/>
        <env name="BCRYPT_ROUNDS" value="4"/>
        <env name="CACHE_DRIVER" value="array"/>
        <env name="DB_CONNECTION" value="sqlite"/>   <!-- ← 追加 -->
        <env name="DB_DATABASE" value=":memory:"/>   <!-- ← 値を変更 -->
        <env name="MAIL_MAILER" value="array"/>
        <env name="PULSE_ENABLED" value="false"/>
        <env name="QUEUE_CONNECTION" value="sync"/>
        <env name="SESSION_DRIVER" value="array"/>
        <env name="TELESCOPE_ENABLED" value="false"/>
    </php>
    ```

11. テストの実行とカバレッジ確認
    以下のコマンドを実行することで、全テストのパスとカバレッジ（70%以上）を確認できます。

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
- **Laravel Service Layer**:WEB・API間でのビジネスロジック共通化
- **Laravel Fortify**: バックエンドの認証ロジック（登録・ログイン・ログアウト）を担当
- **Laravel Lang**: エラーメッセージやバリデーション項目の日本語化対応
- **Nginx**: Webサーバー（ブラウザからのリクエスト受付）
- **MySQL 8.0 / phpMyAdmin**: データベースと管理ツール
- **Docker / Laravel Sail**: 開発環境の構築・実行
- **Tailwind CSS / Vite / Alpine.js**: フロントエンド開発ツール
- **Laravel Pint**: コードスタイル校正
- **API Resources (JsonResource)**:APIレスポンスのデータ構造定義および変換

## APIエンドポイント一覧

| HTTPメソッド | URI                        | 説明                                           | 認証 |
| :----------- | :------------------------- | :--------------------------------------------- | :--- |
| GET          | /api/v1/contacts           | お問い合わせ一覧（検索・ページネーション付き） | 不要 |
| GET          | /api/v1/contacts/{contact} | お問い合わせ詳細（カテゴリ・タグ含む）         | 不要 |
| POST         | /api/v1/contacts           | お問い合わせ新規作成                           | 不要 |
| PUT          | /api/v1/contacts/{contact} | お問い合わせ更新                               | 不要 |
| DELETE       | /api/v1/contacts/{contact} | お問い合わせ削除                               | 不要 |

## 懸念点・今後の改善点

- **認証・権限管理**: 機能実装確認フェーズの構成をベースとしているため、新規登録（/register）後にそのまま管理画面（/admin）へ遷移できる簡易的な仕様になっている。一般公開や本番運用を行う場合は、新規登録の制限や管理者ロール・権限チェックの導入が必要。

- **開発用サービス・環境設定**: docker-compose.yml に phpmyadmin などの開発・検証向け定義が含まれているため、本番環境へ展開する際はサービス構成や公開範囲・アクセス制御を見直す必要がある。

**開発環境URL**: http://localhost

**作成者**:乾 華菜
