# 開発用フルサンプルDB

このスナップショットはローカル開発・画面確認用です。本番DBにはインポートしないでください。社員情報はサンプル、メールは `example.com` または既存のシステムテスト用アドレスです。含まれるパスワードはテスト専用です。

## 含まれるデータ

- 管理者1名、社員15名
- ジャンル12件、店舗10件
- 領収書30件、口コミ18件、お気に入り33件、おすすめ33件
- 店舗・料理画像40枚、領収書のサンプル画像1枚

`database.sql` はスキーマとサンプル行を含みます。画像はこのプロジェクトの `backend/storage/app/public` と `backend/storage/app/private` 以下に、DBに保存されたパスと同じ位置で格納しています。

## 利用方法

空のローカルDBにインポートしてください。すでにMigrationを実行したDBにはインポートしないでください。

```bash
docker compose up -d db
# Git Bash / macOS / Linux
cat backend/database/snapshots/full-demo/database.sql | docker compose exec -T db mysql -uapp -papp megourmet
cd backend
php artisan storage:link
```

通常の開発環境では、SQLを直接インポートせず、次のコマンドで同じパターンのデータを作れます。

```bash
cd backend
php artisan sample:setup --pattern=demo --users=16 --restaurants=10 --seed=2026 --reset
```

管理者の初期テストログインは `admin` / `megurume-admin-!`、サンプル社員は `sample0001` 以降 / `1234` です。