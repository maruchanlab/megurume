# メグルメの実装と設計照合

確認基準は `origin/main` の `dee7260`。要件定義書 v3.30、構想設計書 v4.00、基本設計書 v5.00の画面・機能と照合した。この文書の修正内容はローカルの `fix/design-audit` にある。

## 最初に見るファイル

- [routes/web.php](../backend/routes/web.php) にURL、HTTPメソッド、呼び出すController、アクセス制限がある。
- [app/Http](../backend/app/Http) にアクセス制限を担うMiddleware、入力を検証するForm Request、処理をつなぐControllerがある。
- [app/Models](../backend/app/Models) にEloquentのテーブルとの対応と関連付けがある。一部の領収書処理はControllerからQuery Builderで直接テーブルを操作する。
- [database/migrations](../backend/database/migrations) がテーブル構造を定義する。業務テーブルの主な構造は [v4.1対応のMigration](../backend/database/migrations/2026_11_29_230000_align_database_with_design_v41.php) にあり、店舗の電話番号は [別のMigration](../backend/database/migrations/2026_11_29_230440_add_phone_number_to_restaurants_table.php) で追加される。
- [resources/views](../backend/resources/views) にBlade画面がある。ログイン前は [authレイアウト](../backend/resources/views/components/layouts/auth.blade.php)、ログイン後は [appレイアウト](../backend/resources/views/components/layouts/app.blade.php) と [共通ヘッダー](../backend/resources/views/components/header.blade.php) を使う。
- [compose.yaml](../compose.yaml) でローカル開発のLaravelとMySQLを構成する。[ファイル保存先](../backend/config/filesystems.php) はディスク設定で決まり、テスト用DBとサンプルの使い方は [サンプルデータ手順](sample-data.md) にある。

## 機能ごとの処理の流れ

| 機能と基本設計のページ | URLから画面・保存までの流れ |
| --- | --- |
| ログイン・ログアウト（p.4） | `GET /login` → [ログインBlade](../backend/resources/views/auth/login.blade.php)。`POST /login` → [LoginRequest](../backend/app/Http/Requests/Auth/LoginRequest.php) → [LoginController](../backend/app/Http/Controllers/Auth/LoginController.php) → [User](../backend/app/Models/User.php)。削除状態とパスワードを確認し、失敗が連続5回に達した場合は制限する。成功時はセッションを更新して初回登録かホームへ移動する。共通ヘッダーの `POST /logout` でセッションを破棄する。 |
| 初回登録（p.5） | `GET /initial-setup` → [InitialSetupController](../backend/app/Http/Controllers/Auth/InitialSetupController.php) → [初回登録Blade](../backend/resources/views/auth/initial-setup.blade.php)。`PUT` → [UpdateInitialSetupRequest](../backend/app/Http/Requests/Auth/UpdateInitialSetupRequest.php) → 同Controller → `users` にフリガナなどとパスワードのハッシュを保存 → ホーム。 |
| 社員・管理者ホーム（pp.6、13） | `GET /` からロール別のホームへ移動。`/restaurants` または修正ブランチの `/admin/restaurants` → [EnsureEmployee](../backend/app/Http/Middleware/EnsureEmployee.php) または [EnsureAdmin](../backend/app/Http/Middleware/EnsureAdmin.php) → [RestaurantIndexRequest](../backend/app/Http/Requests/RestaurantIndexRequest.php) → [RestaurantController](../backend/app/Http/Controllers/RestaurantController.php) → 店舗・ジャンル・口コミを取得 → [一覧Blade](../backend/resources/views/restaurants/index.blade.php) → [店舗カード](../backend/resources/views/components/restaurant-card.blade.php)。[DailyRecommendation](../backend/app/Models/DailyRecommendation.php) が日本時間の日付でおすすめを管理する。 |
| 店舗登録（p.9） | `GET /restaurants/create` → [RestaurantController](../backend/app/Http/Controllers/RestaurantController.php) → [登録Blade](../backend/resources/views/restaurants/create.blade.php)。`POST /restaurants` → [StoreRestaurantRequest](../backend/app/Http/Requests/StoreRestaurantRequest.php) → 同Controller → 店舗・料理写真を `public` に保存し、[Restaurant](../backend/app/Models/Restaurant.php) が `restaurants` に相対パスと店舗情報を保存 → ホーム。ブラウザーは `/storage/…` で写真を表示する。 |
| 店舗詳細・口コミ・お気に入り（pp.7、15） | `main` に `restaurants.show` がない間、店舗カードは店名を通常のテキストで表示する。詳細画面、口コミ、お気に入りへの接続は [PR #31](https://github.com/maruchanlab/megurume/pull/31) にある。 |
| 店舗編集・削除（pp.8、17） | 登録者本人と管理者の編集・削除、管理者の健康ランチ手当変更は [PR #32](https://github.com/maruchanlab/megurume/pull/32) にある。 |
| 社員の領収書（pp.10–11） | `/receipts` と `/receipts/create` → EnsureEmployee → [EmployeeReceiptController](../backend/app/Http/Controllers/EmployeeReceiptController.php) → [領収書Blade](../backend/resources/views/receipts)。`POST /receipts` は [StoreReceiptRequest](../backend/app/Http/Requests/StoreReceiptRequest.php) で入力を検証し、健康ランチ手当の対象店舗かを保存直前にも確認する。画像は非公開の `local`、提出情報は `receipts` に保存する。一覧・詳細・画像の取得は本人の提出分に限定する。 |
| マイページ（p.12） | `GET /profile` → EnsureEmployee → [ProfileController](../backend/app/Http/Controllers/ProfileController.php) → [マイページBlade](../backend/resources/views/profile/show.blade.php)。`PATCH /profile` → [UpdateProfileRequest](../backend/app/Http/Requests/UpdateProfileRequest.php) → Controller → `users` の本人情報を保存 → マイページ。パスワードを変更する場合は現在のパスワードも確認する。 |
| 管理者の領収書（p.16） | `/admin/receipts` → EnsureAdmin → [AdminReceiptController](../backend/app/Http/Controllers/Admin/ReceiptController.php) → [Receipt](../backend/app/Models/Receipt.php) と [管理者用Blade](../backend/resources/views/admin/receipts)。承認・却下では未承認の提出だけ更新し、処理日時・処理者も保存する。却下理由は [RejectReceiptRequest](../backend/app/Http/Requests/RejectReceiptRequest.php) で検証する。社員側は同じ提出データから状態と理由を表示する。画像は [ReceiptImages](../backend/app/Support/ReceiptImages.php) 経由で配信する。 |
| 管理者のユーザー管理（p.14）と再設定メール | 一覧・登録・編集・削除・送信ボタンは `main` に未実装。`feature/admin-user-list` は調査時点で `main` と同じコミット。[PasswordResetService](../backend/app/Services/PasswordResetService.php) と [MailSender](../backend/app/Services/MailSender.php) に送信側の共通処理がある。受信者は `/reset-password/{token}` → [PasswordResetController](../backend/app/Http/Controllers/Auth/PasswordResetController.php) → [再設定Blade](../backend/resources/views/auth/reset-password.blade.php) → 同Controllerの更新 → ログインと進む。有効なリンクで更新するとトークンは消費され、ログイン失敗回数も戻る。 |
| サンプルデータ | [SetupSampleData](../backend/app/Console/Commands/SetupSampleData.php) と [ResetSampleData](../backend/app/Console/Commands/ResetSampleData.php) → [SampleData](../backend/app/Support/SampleData.php) とSeeders → 開発DBと各ディスク。固定の `system-test` は店舗10件を入れ、領収書の提出や手当対象への変更をテスト操作で行う。`demo` は店舗や領収書を生成し、複数ページや処理状態を確認できる。 |

## 設計照合で修正した点

| 確認結果 | ローカルブランチでの修正 |
| --- | --- |
| 基本設計p.13では管理者ホームに店舗一覧・検索・今日のおすすめがある。基準の `main` はログイン成功の仮表示だった。 | 管理者専用の入口で、既存の一覧処理・カード・検索を利用する。 |
| 初回登録前の社員でも、店舗登録URLを直接開いたり送信したりできた。 | 画面と保存の両方に初回登録のチェックを入れた。 |
| 基本設計p.9の確認ポップアップがなく、登録フォームに共通ヘッダーがなかった。最高価格だけを入れると金額比較で弾かれた。 | 共通レイアウトと登録確認を追加し、両方を入力したときに価格を比較する。画像は所定の固定枠に保存し、登録が失敗した場合は今回作成した写真を削除する。 |
| 手当対象から外れた店舗をおすすめから除くと、候補が残っていても3枠を埋め直せなかった。生成データにも対象外の店が混ざっていた。 | 有効な枠を残して空いた枠だけ補う。生成データは対象店と日本時間の日付で作る。 |
| パスワードの再設定前に作られたセッションで認証済みの画面に進めた。また、初回登録を同時に送信すると後の操作で内容を上書きし得た。 | ログイン時からLaravelのセッション認証を適用する。初回登録は保存直前に行ロック下でロール・完了状態を再確認する。 |
| ログアウト後に保護画面へ再アクセスするテストがある。認証後の画面や領収書画像にはブラウザーのキャッシュに保存しない指定も必要だった。 | ログイン後の画面と画像のレスポンスに `no-store` を適用する。 |

## 統合と仕様確認が残る箇所

- 店舗カードから詳細、詳細から店舗編集・領収書提出に進む操作は、#31と#32を統合した状態での確認が必要。調査時点では両方のPRがOpenで、mainとの競合とCIの失敗があった。
- 管理者ユーザー管理は未実装。社員IDの変更可否と編集項目は、基本設計とシステムテスト仕様書で差がある。
- おすすめは現在、対象店舗から選ぶ。要件定義にある評価・お気に入りでの選出条件は、基本設計の3店舗表示と合わせて確認する。
- 管理者の領収書一覧は利用日で絞り込む。要件の提出日、基本設計p.16の支払日と意味が異なる。社員側の日付絞り込みとあわせて基準を決める必要がある。
- 価格・画像の上限や重複領収書の扱いなど、資料間で確認が必要な事項は [仕様の確認事項](review-unresolved.md) に記載している。
