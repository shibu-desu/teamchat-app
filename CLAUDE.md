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
