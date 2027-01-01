# プロジェクト名

お問い合わせフォーム（Contact Form App）

## 概要

Laravelを使用したお問い合わせフォームおよび管理システムです。
COACHTECHの確認テスト課題として開発しました。

一般ユーザーはお問い合わせの登録ができ、管理者はお問い合わせの検索・詳細表示・削除・タグ管理・CSVエクスポートができます。
また、REST APIによるお問い合わせ情報のCRUD操作にも対応しています。

## 主な機能

### 一般ユーザー

- お問い合わせ入力
- バリデーション
- 入力内容の確認・修正
- お問い合わせの登録
- サンクスページの表示

### 管理者

- ユーザー登録
- ログイン・ログアウト
- お問い合わせ一覧表示
- キーワード・性別・カテゴリ・日付による検索
- ページネーション（7件ずつ表示）
- お問い合わせ詳細表示・削除
- タグの登録・編集・削除
- CSVエクスポート

### API

| HTTPメソッド | エンドポイント             | 機能           |
| ------------ | -------------------------- | -------------- |
| GET          | /api/v1/contacts           | 一覧取得・検索 |
| GET          | /api/v1/contacts/{contact} | 詳細取得       |
| POST         | /api/v1/contacts           | 新規登録       |
| PUT          | /api/v1/contacts/{contact} | 更新           |
| DELETE       | /api/v1/contacts/{contact} | 削除           |

## 使用技術

- PHP 8.2.37
- Laravel 10.50.5
- MySQL 8.0.46
- Laravel Fortify 1.36.2
- Laravel Sail
- Docker
- phpMyAdmin
- Blade
- Tailwind CSS
- JavaScript
- Vite
- PHPUnit
- Git / GitHub

## ER図

![ER図](ER.drawio.png)

## 環境構築手順

Docker Desktopがインストールされ、起動していることを前提とします。

### 1. リポジトリをクローン

```bash
git clone git@github.com:tomoyukin1217-star/contact-form-app.git
cd contact-form-app
```

※ SSH接続の設定およびリポジトリへのアクセス権限が必要です。

### 2. 環境変数の設定

```bash
cp .env.example .env
```

.envファイルのデータベース設定を以下の内容に変更してください。

```env
DB_CONNECTION=mysql
DB_HOST=mysql
DB_PORT=3306
DB_DATABASE=laravel
DB_USERNAME=sail
DB_PASSWORD=password
```

### 3. Laravelパッケージのインストール

```bash
docker run --rm \
  -u "$(id -u):$(id -g)" \
  -v "$(pwd):/var/www/html" \
  -w /var/www/html \
  laravelsail/php82-composer:latest \
  composer install
```

### 4. Laravel Sailの起動

```bash
./vendor/bin/sail up -d
```

以降のコマンドはLaravel Sailを使用します。
sailのエイリアスを設定している場合は、./vendor/bin/sailをsailに置き換えることができます。

### 5. アプリケーションキーの作成

```bash
./vendor/bin/sail artisan key:generate
```

### 6. データベースのマイグレーションとシーディング

```bash
./vendor/bin/sail artisan migrate:fresh --seed
```

※ migrate:freshは既存のテーブルとデータを削除します。
初回の環境構築時に実行してください。

以下の初期データが作成されます。

| データ         | 件数 |
| -------------- | ---: |
| 管理者ユーザー |  1件 |
| カテゴリ       |  5件 |
| タグ           |  5件 |
| お問い合わせ   | 20件 |

### 7. フロントエンド用パッケージのインストール

```bash
./vendor/bin/sail npm install
```

### 8. フロントエンド用ビルドサーバの起動

```bash
./vendor/bin/sail npm run dev
```

ビルドサーバを起動した状態でブラウザからアクセスしてください。

### 9. テストの実行

別のターミナルを開き、以下のコマンドを実行してください。

```bash
./vendor/bin/sail artisan test
```

コードカバレッジの測定

```bash
./vendor/bin/sail artisan test --coverage
```

## テスト結果

| 項目             |        結果 |
| ---------------- | ----------: |
| 基本テスト要件   | 15 / 15項目 |
| 応用テスト要件   |   9 / 9項目 |
| 成功テスト数     |       143件 |
| 失敗テスト数     |         0件 |
| Assertions       |       804回 |
| コードカバレッジ |       78.8% |

コードカバレッジは目標の70%超を達成しています。

テストにはtestingデータベースを使用しています。

## テスト用管理者アカウント

シーディングによって作成される管理者アカウントです。

| 項目           | 内容             |
| -------------- | ---------------- |
| 名前           | Test User        |
| メールアドレス | test@example.com |
| パスワード     | password         |

## URL

| 画面             | URL                              |
| ---------------- | -------------------------------- |
| お問い合わせ画面 | http://localhost/                |
| サンクスページ   | http://localhost/thanks          |
| 管理者登録画面   | http://localhost/register        |
| ログイン画面     | http://localhost/login           |
| 管理画面         | http://localhost/admin           |
| phpMyAdmin       | http://localhost:8080            |
| お問い合わせAPI  | http://localhost/api/v1/contacts |

## phpMyAdmin接続情報

| 項目         | 内容     |
| ------------ | -------- |
| サーバー     | mysql    |
| ユーザー名   | sail     |
| パスワード   | password |
| データベース | laravel  |

## 開発環境の停止

```bash
./vendor/bin/sail down
```

## 注意事項

本アプリケーションは学習および確認テスト課題の提出を目的としたローカル開発用アプリケーションです。

課題指定のLaravelバージョンに合わせて開発しているため、依存パッケージに既知のセキュリティ上の問題が残っています。

また、課題仕様に従い、お問い合わせAPIには認証・認可を設けていません。

本番環境への公開や実際の個人情報の取り扱いは想定していません。
