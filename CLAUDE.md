# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## 開発環境

すべて Laravel Sail（Docker）経由で実行する。PHP / MySQL はコンテナ側にあり、ホストの `php` は前提にしない。

```bash
./vendor/bin/sail up -d              # 開発環境を起動する
./vendor/bin/sail down               # 停止する
./vendor/bin/sail artisan migrate    # マイグレーションを実行する
./vendor/bin/sail pint               # コード整形（Laravel Pint）
./vendor/bin/sail npm run dev        # Vite
```

PHP と artisan は必ず `./vendor/bin/sail` を頭に付けて実行してください。
このアプリは Docker の中で動いているので、`php artisan` では動きません。

## 決めごとの在りか

中身はここに写さない。必要になったら開くこと。

| 何が書いてあるか | どこにあるか |
|:--|:--|
| 開発コマンド・アーキテクチャ・コードルール | `CLAUDE.md`（このファイル） |
| 仕様書（クライアントの要求） | `docs/spec.md`。**変えない** |
| 設計書一式（このアプリの決めごとの正本） | `docs/design/`（構成は `docs/design/README.md`） |
| 画面の見本 | `mockup/`（`index.html` から全画面） |
| 受け入れ条件とテスト観点 | `docs/design/acceptance.md` |

実装と設計書が食い違ったら、**コードではなく `docs/design/` を先に直す**。設計書は提出物の中心で、最後まで実物と一致させる。

## コードの書き方

- 入力チェックはコントローラーの `validate()` に書き、設計書の「入力チェックとメッセージ一覧」と同じ内容にする。
- 画面に出す入力チェックのメッセージは日本語にする。

## 守ってほしい書き方

実装中に判断を誤りやすい決めごとをまとめた。理由は設計書にある。

- 名前は Laravel の慣例に合わせる（モデルは単数・テーブルは複数・中間テーブルは単数のアルファベット順・コントローラは `<モデル名>Controller`）。
- 同じ判断を2か所に書かない。権限の判定はポリシーに1か所だけ置く。
- ネストを深くしない。当てはまらない場合を先に返してから、本筋を書く。
- 整形は Laravel Pint に任せる（`./vendor/bin/sail pint`）。見た目を手で揃えない。
- **JavaScript は使わない**（`docs/design/questions.md` の決めごと）。文字数の表示・その場編集・削除の確認は、画面を開き直す形で作る。

| 決めごと | 在りか |
|:--|:--|
| メッセージ（返信含む）の削除は `deleted_at` を更新するだけ。行を消さない | `docs/design/data.md` §2 messages、`docs/design/behavior.md` §1 |
| チャンネルの削除は物理削除。メッセージ・返信・`channel_user` もすべて消す | `docs/design/data.md` §2、`docs/design/features.md` F-08 |
| 「見えないリソース」は理由を問わず 404。403 は「見えているリソースへの操作を弾く」場合だけ | `docs/design/behavior.md` §3 |
| チャンネル名の重複チェックはアプリ側クエリで、対象は「そのユーザーが見えるチャンネル」に限る。DB の UNIQUE 制約は置かない | `docs/design/data.md` §2 channels ※1 |
| チャンネル作成時は公開・プライベートを問わず作成者の行を `channel_user` に挿入する | `docs/design/data.md` §2 channel_user |
| ログイン・新規登録の成功後は `/home` でなく先頭チャンネルへリダイレクトする | `docs/design/permissions-api.md` §2 ※2 |
| 検索（F-18）・公開 API（F-19/F-20）は「呼べる権限あり」でも返すデータをクエリで絞る必要がある | `docs/design/permissions-api.md` §1「この表に収まらないアクセス制御」 |
| 返信件数は削除済みの返信も含めてカウントする | `docs/design/data.md` §2 messages、`docs/design/behavior.md` §2 |

## Git とプルリクエスト

イシュー1件に1本のブランチを切り、プルリクエストで受け取る。

PR 本文のテンプレート:

```markdown
## 変更内容

-

## 受け入れ条件と照合

| # | 条件 | 結果 |
|---|---|---|
| 1 |  | ✅ / ❌ |

## テスト

X 件、X.XXs

Closes #<イシュー番号>
```

## 触らないでほしいもの

- `.env`: 読む必要も書く必要もありません。値が要るときは私に聞いてください。
- `vendor/`・`node_modules/`・`storage/`: 自動で作られるフォルダです。
- すでに実行済みのマイグレーションファイル: 書き換えず、新しく1つ追加してください。
