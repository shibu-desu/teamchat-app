# チームチャットアプリ

## 何のアプリか

社内で使う小さなチームチャットです。チャンネルを作り、メッセージを投稿し、スレッドで返信できます。公開チャンネルは全員が、プライベートチャンネルはメンバーだけが見られます。

- Laravel 10 / MySQL 8.4。Docker（Laravel Sail、PHP 8.5）で動かします
- 画面は PC のブラウザ専用（最小幅 1280px）。**JavaScript は使いません**。編集・削除の確認・ページ切り替えは、画面を開き直す形で作っています
- 仕様書は `docs/spec.md`、決めごとの正本は `docs/design/` です

> **作りかけの機能があります。** 検索（F-18）と公開 API（F-19・F-20）は設計済みですが、まだ実装していません。ほかにも設計書と実物の食い違いが残っています。一覧は [`docs/acceptance-report.md`](docs/acceptance-report.md) にあります。

## できること

機能の正本は [`docs/design/features.md`](docs/design/features.md) です。ID はそこに合わせています。

| 分類 | できること | 状態 |
|:--|:--|:--|
| 認証 | 新規登録（F-01）・ログイン（F-02）・ログアウト（F-03） | 動く |
| チャンネル | 一覧（F-05）・作成（F-06）・編集（F-07）・削除（F-08） | 動く（※1） |
| メンバー | プライベートチャンネルのメンバー一覧・追加・外す（F-09〜F-11）。作成者は外せない | 動く |
| メッセージ | 一覧（F-12）・投稿（F-13）・編集（F-14）・削除（F-15） | 動く（※2） |
| スレッド | スレッドの表示・返信の投稿（F-16・F-17）。返信は1段まで | 動く（※3） |
| 検索 | 見えるチャンネルのメッセージを検索（F-18） | **未実装** |
| 公開 API | 公開チャンネルの一覧・メッセージ一覧（F-19・F-20） | **未実装** |
| 見える範囲 | ログインしていない人はログイン画面へ。見えないチャンネルは 404（F-21） | 動く |
| 初期データ | アカウント3つ・チャンネル4つ・メッセージ（F-22） | 動く |

- ※1 返信の付いたメッセージがあるチャンネルは、いまは削除に失敗します
- ※2 いまは一番古い50件が最初のページに出ます（設計は「新しい50件」）
- ※3 返信0件のメッセージからは返信を始められません。削除済みの元メッセージのスレッドは開けません

作らないもの（通知・DM・添付・リアクション・既読管理・管理者機能など）は `docs/design/features.md` の「今回作らないもの」にあります。

## 動かす

必要なもの: Git、Docker（Docker Desktop または WSL2 上の Docker）。ホストに PHP や Composer は要りません。

```bash
# 1. 取得する
git clone git@github.com:shibu-desu/teamchat-app.git
cd teamchat-app

# 2. 設定ファイルを作る
cp .env.example .env

# 3. PHP の依存をインストールする（初回だけ。Sail がまだ無いので Docker で直接実行）
docker run --rm \
    -u "$(id -u):$(id -g)" \
    -v "$(pwd):/var/www/html" \
    -w /var/www/html \
    laravelsail/php84-composer:latest \
    composer install --ignore-platform-reqs

# 4. 起動する
./vendor/bin/sail up -d

# 5. アプリケーションキーを作り、テーブルと初期データを入れる
./vendor/bin/sail artisan key:generate
./vendor/bin/sail artisan migrate --seed
```

ブラウザで <http://localhost/login> を開きます（`/` にはページがありません。`.env` の `APP_PORT` を変えているときはそのポート）。

- 初回起動直後に MySQL へつながらない（Connection refused）ときは、少し待ってから `migrate --seed` をやり直します
- 初期データを入れ直すときは `./vendor/bin/sail artisan migrate:fresh --seed`（データはすべて消えます）
- 止めるときは `./vendor/bin/sail down`
- PHP と artisan は必ず `./vendor/bin/sail` 経由で実行します。ホストの `php artisan` は動きません

## ログインする

初期データのアカウントは3つです。パスワードはどれも `password` です。

| 表示名 | メールアドレス | パスワード |
|:--|:--|:--|
| 佐藤 太郎 | `sato@example.com` | `password` |
| 鈴木 花子 | `suzuki@example.com` | `password` |
| 高橋 健 | `takahashi@example.com` | `password` |

ログインすると先頭チャンネル「全体連絡」が開きます。新規登録（`/register`）で自分のアカウントも作れます。招待や承認は要りません。

初期データのチャンネルは4つです。

| チャンネル | 公開範囲 | 作成者 | メンバー |
|:--|:--|:--|:--|
| 全体連絡 | 公開 | 鈴木 | （全員が見られる） |
| 開発 | 公開 | 佐藤 | （全員が見られる） |
| 雑談 | 公開 | 高橋 | （全員が見られる） |
| 採用プロジェクト | プライベート | 佐藤 | 佐藤・鈴木 |

## ひととおり触ってみる

1. **佐藤 太郎**でログインします。左のサイドバーに4つのチャンネルが並びます
2. 「開発」を開き、メッセージを投稿します。自分の投稿の右上にある鉛筆アイコン（編集）で本文を直すと「編集済み」が付き、ごみ箱アイコン（削除）は確認ページを挟んで「このメッセージは削除されました」に変わります
3. 返信の付いたメッセージの「返信」のリンクからスレッドを開き、返信を投稿します。スレッドはチャンネルの右側に開きます
4. サイドバーの「チャンネル一覧を見る」を開き、その画面の「チャンネルを作る」ボタンから、プライベートのチャンネルを作ります。公開範囲は作成後に変えられません
5. 作ったチャンネルの「メンバー」画面で、鈴木 花子を追加します。作成者（自分）は外せません
6. ログアウトして**高橋 健**でログインし、「採用プロジェクト」の URL（`/channels/4`）を直接開きます。メンバーではないので **404** になります
7. 佐藤でログインし直して、自分が作ったチャンネルの編集画面を開きます。名前を入力して削除を確定すると、メッセージごと消えます。ただしいまは、返信付きのメッセージがあるチャンネル（初期データの「開発」など）の削除は失敗します。試すなら手順4で作ったチャンネルを使い、返信は付けないでください。他人のチャンネルの `/channels/{id}/edit` を開くと **403** になります

画面の見本は `mockup/index.html` をブラウザで開くと全10画面を見られます（サーバ不要）。

## 公開 API

**まだ実装していません。** 設計は [`docs/design/permissions-api.md`](docs/design/permissions-api.md) §3 にあります。ログイン不要の読み取り専用で、次の2つだけを作る予定です。

| Method | URI | 返すもの |
|:--|:--|:--|
| GET | `/api/channels` | 公開チャンネルの一覧（`id`・`name`・`description`・`created_at`） |
| GET | `/api/channels/{channel}/messages` | 公開チャンネルのメッセージ（返信と削除済みを除く。50件ずつ） |

プライベートチャンネルは、件数・名前とも返しません。

## テストと整形

```bash
./vendor/bin/sail test                     # 全テスト
./vendor/bin/sail test --filter ReplyTest  # クラスを指定して実行
./vendor/bin/sail pint                     # コード整形（Laravel Pint）
```

- 全部で 71 件（2026-12-22 時点、約2秒）。MySQL の `testing` データベースを使います（Sail の MySQL コンテナの初回起動時に自動で作られます）
- Feature テストは `tests/Feature/` にあります（認証・チャンネル・メンバー・メッセージ・スレッド・初期データ）
- 受け入れ条件とテスト観点は `docs/design/acceptance.md` にあります

## 中身の地図

| 知りたいこと | 見る場所 |
|:--|:--|
| 仕様書（クライアントの要求。変えない） | `docs/spec.md` |
| 設計書一式（決めごとの正本。構成は `docs/design/README.md`） | `docs/design/` |
| 機能一覧と、作らないもの | `docs/design/features.md` |
| 確認事項と回答（`Q-` / `A-` の番号の元） | `docs/design/questions.md` |
| 画面・入力チェックのメッセージ | `docs/design/screens.md` |
| テーブル定義・ER 図・CRUD 表 | `docs/design/data.md` |
| 権限・ルーティング・公開 API | `docs/design/permissions-api.md` |
| 状態遷移・例外方針 | `docs/design/behavior.md` |
| 受け入れ条件・テスト観点 | `docs/design/acceptance.md` |
| 設計書と実物の突き合わせ結果 | `docs/acceptance-report.md` |
| 画面の見本 | `mockup/`（入口は `index.html`） |
| ルート | `routes/web.php`（画面）、`routes/api.php`（API。まだ空） |
| コントローラー・ポリシー | `app/Http/Controllers/`、`app/Policies/`（権限の判定はここに1か所だけ） |
| マイグレーション・初期データ | `database/migrations/`、`database/seeders/` |
| テスト | `tests/Feature/` |
| 開発の進め方（Claude Code 向けの決めごと） | `CLAUDE.md` |

実装と設計書が食い違ったら、コードではなく `docs/design/` を先に直します。
