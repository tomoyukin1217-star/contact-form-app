## プロジェクト名

ここにプロジェクトの名前を記載

## 概要

ここに概要を記載

## ER図

![ER図](ER.drawio.png)

## 環境構築手順

1. リポジトリをクローン

```
git clone ここにリポジトリURLを記載
cd ここにcloneで作成されたディレクトリ名を記載
```

2. 環境変数の設定

```
cp .env.example .env
```

```
DB_CONNECTION=mysql
DB_HOST=mysql
DB_PORT=3306
DB_DATABASE=laravel
DB_USERNAME=sail
DB_PASSWORD=password
```

3. Laravelパッケージのインストール

```
docker run --rm \
  -u "$(id -u):$(id -g)" \
  -v "$(pwd):/var/www/html" \
  -w /var/www/html \
  laravelsail/php82-composer:latest \
  composer install
```

4. Laravel Sailの起動

```
sail up -d
```

5. アプリケーションキーの作成

```
sail artisan key:generate
```

6. データベースのマイグレーションとシーディング

```
sail artisan migrate:fresh --seed
```

7. フロントエンド用パッケージのインストール

```
sail npm install
```

8. フロントエンド用ビルドサーバの起動

```
sail npm run dev
```

9. テストの実行

```
sail artisan test
```
