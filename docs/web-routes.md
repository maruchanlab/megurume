# メグルメの画面URLとルート名

2026年12月8日時点の実装に対応します。Bladeのリンクやフォームに以下のルート名を使います。ルートを追加するときはURL・名前・権限をこの表にも反映してください。

## 共通と認証

| メソッド | URL | ルート名 | 対象 | 状況 |
| --- | --- | --- | --- | --- |
| GET | `/login` | `login` | 未ログインのユーザーにログイン画面を表示 | 実装済み |
| POST | `/login` | `login.store` | 未ログインのユーザーのログイン処理 | 実装済み |
| POST | `/logout` | `logout` | ログイン済みユーザー | 実装済み |
| GET | `/` | `home` | 社員と管理者のトップ。店舗一覧・検索・絞り込み・今日のおすすめ | 実装済み |
| GET | `/initial-setup` | `initial-setup` | 初回登録未完了の社員 | 実装済み |
| PUT | `/initial-setup` | `initial-setup.update` | 初回登録未完了の社員 | 実装済み |
| GET | `/profile` | `profile.show` | 初回登録を終えた社員本人のマイページ | 実装済み |
| PATCH | `/profile` | `profile.update` | 社員本人のプロフィール更新・任意のパスワード変更 | 実装済み |
| GET | `/reset-password/{token}` | `password.reset` | メールから開く再設定画面 | 実装済み |
| POST | `/reset-password` | `password.update` | 有効な再設定情報による更新 | 実装済み |

## 店舗・口コミ・お気に入り

| メソッド | URL | ルート名 | 対象 | 状況 |
| --- | --- | --- | --- | --- |
| GET | `/restaurants` | `restaurants.index` | 初回登録を終えた社員の一覧・検索・絞り込み | 実装済み |
| GET | `/restaurants/create` | `restaurants.create` | 店舗登録フォーム | 実装済み |
| POST | `/restaurants` | `restaurants.store` | 店舗登録 | 実装済み |
| GET | `/restaurants/{restaurant}` | `restaurants.show` | 店舗詳細 | 実装済み |
| GET | `/restaurants/{restaurant}/edit` | `restaurants.edit` | 店舗の編集画面 | 実装済み |
| PUT | `/restaurants/{restaurant}` | `restaurants.update` | 店舗の更新 | 実装済み |
| DELETE | `/restaurants/{restaurant}` | `restaurants.destroy` | 店舗の削除 | 実装済み |
| POST | `/restaurants/{restaurant}/favorite` | `restaurants.favorite.store` | 社員本人のお気に入り登録 | 実装済み |
| DELETE | `/restaurants/{restaurant}/favorite` | `restaurants.favorite.destroy` | 社員本人のお気に入り解除 | 実装済み |
| POST | `/restaurants/{restaurant}/reviews` | `restaurants.reviews.store` | 社員の口コミ投稿 | 実装済み |
| PATCH | `/restaurants/{restaurant}/reviews/{review}` | `restaurants.reviews.update` | 投稿者本人の口コミ編集 | 実装済み |
| DELETE | `/restaurants/{restaurant}/reviews/{review}` | `restaurants.reviews.destroy` | 投稿者本人・管理者の口コミ削除 | 実装済み |

店舗の詳細・編集・削除は共通ルートを使います。編集・削除は登録者本人または管理者に限ります。健康ランチ対象設定と削除済みデータの参照は管理者が行います。

## 社員の領収書

| メソッド | URL | ルート名 | 対象 | 状況 |
| --- | --- | --- | --- | --- |
| GET | `/receipts` | `receipts.index` | 本人の提出一覧。利用日・承認状況で絞り込み | 実装済み |
| GET | `/receipts/create` | `receipts.create` | 提出フォーム | 実装済み |
| POST | `/receipts` | `receipts.store` | 新規提出 | 実装済み |
| GET | `/receipts/{receipt}` | `receipts.show` | 本人の提出詳細 | 実装済み |
| GET | `/receipts/{receipt}/image` | `receipts.image` | 本人の領収書画像 | 実装済み |

店舗詳細から提出フォームを開く場合は、店舗を初期選択するため `/receipts/create?restaurant_id=…` を使います。提出時にも店舗が健康ランチ対象かを確認します。

## 管理者

| メソッド | URL | ルート名 | 対象 | 状況 |
| --- | --- | --- | --- | --- |
| GET | `/admin/users` | `admin.users.index` | ユーザー一覧 | 実装済み |
| POST | `/admin/users` | `admin.users.store` | ユーザー登録 | 実装済み |
| GET | `/admin/users/{user}` | `admin.users.show` | ユーザー参照 | 実装済み |
| PATCH | `/admin/users/{user}` | `admin.users.update` | ユーザー編集 | 実装済み |
| DELETE | `/admin/users/{user}` | `admin.users.destroy` | ユーザー削除 | 実装済み |
| POST | `/admin/users/{user}/password-reset` | `admin.users.password-reset.store` | 再設定メール送信 | 実装済み |
| GET | `/admin/receipts` | `admin.receipts.index` | 全社員の領収書一覧。支払日・承認状態で絞り込み | 実装済み |
| GET | `/admin/receipts/{receipt}` | `admin.receipts.show` | 領収書詳細 | 実装済み |
| GET | `/admin/receipts/{receipt}/image` | `admin.receipts.image` | 領収書画像 | 実装済み |
| PATCH | `/admin/receipts/{receipt}/payment` | `admin.receipts.payment` | 承認済み領収書の支払日を記録 | 実装済み |
| POST | `/admin/receipts/{receipt}/approve` | `admin.receipts.approve` | 承認 | 実装済み |
| POST | `/admin/receipts/{receipt}/reject` | `admin.receipts.reject` | 却下 | 実装済み |

## 共通ヘッダーの接続

- 社員は `profile.show` と `receipts.index`、管理者は `admin.users.index` と `admin.receipts.index` を使います。未登録のルートはヘッダーで準備中として表示されます。
- 各画面は `<x-layouts.app title="画面名">…</x-layouts.app>` で共通レイアウトを使えます。開発環境ではレイアウトが Tailwind Play CDN を読み込みます。
- 画面遷移と保存処理の権限はルート・コントローラ側で確認します。ルートを追加したら `php artisan route:list --except-vendor` で名前とメソッドを確認できます。
