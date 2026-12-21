# チームチャットアプリ データ設計

根拠の書き方: `spec §` は `docs/spec.md` の節、`*.html` は `mockup/` の画面、`DG §` は `mockup/design-guide.md` の節、`Q-xx` / `A-xx` は `questions.md` の確認事項・回答番号。

---

## 1. ER 図

```mermaid
erDiagram
    users {
        bigint id PK
        varchar name
        varchar email
        varchar password
        timestamp email_verified_at
        varchar remember_token
        timestamp created_at
        timestamp updated_at
    }
    channels {
        bigint id PK
        varchar name
        varchar description
        boolean is_private
        bigint owner_id FK
        timestamp created_at
        timestamp updated_at
    }
    channel_user {
        bigint channel_id FK
        bigint user_id FK
        timestamp created_at
    }
    messages {
        bigint id PK
        bigint channel_id FK
        bigint user_id FK
        bigint parent_id FK
        text body
        timestamp edited_at
        timestamp deleted_at
        timestamp created_at
        timestamp updated_at
    }

    users ||--o{ channels : "owner_id（作成者）"
    users ||--o{ channel_user : "user_id"
    channels ||--o{ channel_user : "channel_id"
    users ||--o{ messages : "user_id"
    channels ||--o{ messages : "channel_id"
    messages ||--o{ messages : "parent_id（返信）"
```

---

## 2. テーブル定義書

### users

| 列名 | 型 | NULL | 制約 | 根拠 |
|:-----|:---|:-----|:-----|:-----|
| id | BIGINT UNSIGNED | NO | PK、AUTO_INCREMENT | |
| name | VARCHAR(30) | NO | | spec §5-1（表示名30文字）、spec §3-1 |
| email | VARCHAR(255) | NO | UNIQUE | spec §3-1、screens.md Q-29（上限255文字） |
| password | VARCHAR(255) | NO | ハッシュ済み | spec §3-1 |
| email_verified_at | TIMESTAMP | YES | Laravel 標準の列。メール確認は作らないため使わない（常に NULL） | A-12（招待・承認なし） |
| remember_token | VARCHAR(100) | YES | Laravel 標準の列。「ログインしたままにする」は作らないため使わない | spec §3-1 |
| created_at | TIMESTAMP | NO | | |
| updated_at | TIMESTAMP | NO | | |

### channels

| 列名 | 型 | NULL | 制約 | 根拠 |
|:-----|:---|:-----|:-----|:-----|
| id | BIGINT UNSIGNED | NO | PK、AUTO_INCREMENT | |
| name | VARCHAR(50) | NO | ※1 | spec §5-1（チャンネル名50文字）、A-03（同名禁止） |
| description | VARCHAR(200) | YES | | spec §3-2（説明）、spec §5-1（200文字） |
| is_private | BOOLEAN | NO | DEFAULT FALSE | spec §3-2（公開・プライベートの2種類） |
| owner_id | BIGINT UNSIGNED | NO | FK → users.id | spec §3-2（チャンネルを作った人だけが管理できる） |
| created_at | TIMESTAMP | NO | | |
| updated_at | TIMESTAMP | NO | | |

> ※1 **A-01 を優先し、DB の UNIQUE 制約は置かない**。重複チェックはアプリ側のクエリで行い、対象を「そのユーザーが見られるチャンネル（公開チャンネル＋自分がメンバーのプライベートチャンネル）」に限定する。自分には見えないプライベートチャンネルと同じ名前を付けることは可能になるため、A-03 の「同名禁止」は**見える範囲**でのみ保証される。エラーメッセージ「同じ名前のチャンネルがすでにあります」も見える範囲でのみ表示される（`questions.md`「回答を受けて残った点」の1番を参照）。

### channel_user

チャンネルのメンバーを管理するテーブル。公開・プライベートを問わず、**チャンネルを作成したときに作成者の行を必ず挿入する**（spec §3-2「チャンネルを作った人はそのチャンネルのメンバーになります」）。プライベートチャンネルではそれに加えて追加メンバーの行も入る（spec §3-3）。

「見られるか」の判定は `channel_user` だけで行わない。`channels.is_private = false`（公開）ならログイン済みの全員が参照でき、`true`（プライベート）のときだけ `channel_user` のメンバー行を確認する。

| 列名 | 型 | NULL | 制約 | 根拠 |
|:-----|:---|:-----|:-----|:-----|
| channel_id | BIGINT UNSIGNED | NO | PK（複合）、FK → channels.id | spec §3-3 |
| user_id | BIGINT UNSIGNED | NO | PK（複合）、FK → users.id | spec §3-3 |
| created_at | TIMESTAMP | NO | | |

### messages

メッセージと返信を同じテーブルで管理する。`parent_id` が NULL のものがチャンネルへの投稿、非 NULL のものが返信（spec §3-5）。返信への返信は作らない（A-08）ため、`parent_id` が指す行の `parent_id` は必ず NULL になる。

| 列名 | 型 | NULL | 制約 | 根拠 |
|:-----|:---|:-----|:-----|:-----|
| id | BIGINT UNSIGNED | NO | PK、AUTO_INCREMENT | |
| channel_id | BIGINT UNSIGNED | NO | FK → channels.id | spec §3-4 |
| user_id | BIGINT UNSIGNED | NO | FK → users.id | spec §3-4（誰がいつ書いたか） |
| parent_id | BIGINT UNSIGNED | YES | FK → messages.id | spec §3-5（返信は元メッセージにぶら下がる）。NULL = 投稿、非 NULL = 返信 |
| body | TEXT | NO | 1,000 文字上限はアプリ側で制御 | spec §3-4、spec §5-1（本文1,000文字） |
| edited_at | TIMESTAMP | YES | NULL = 未編集、非 NULL = 最終編集日時 | spec §3-4（直したことが分かる印） |
| deleted_at | TIMESTAMP | YES | NULL = 未削除、非 NULL = 削除日時。行は残す（ソフトデリート） | spec §3-4（削除されました）、設計決定（案 A） |
| created_at | TIMESTAMP | NO | 投稿日時 | spec §3-4（誰がいつ書いたか） |
| updated_at | TIMESTAMP | NO | | |

> `body` は削除後も保持する（設計決定：案 A）。`deleted_at` が非 NULL の行は、検索（F-18、Q-22）・公開 API（F-20、A-11）から除外する。除外漏れに注意（`questions.md` 相談事項として記載済み）。

### Laravel 標準のテーブル（アプリの機能からは使わない）

Laravel の初期マイグレーションで作られるテーブル。上の4テーブルとつながりがなく、どの機能（F-xx）も読み書きしないため、ER 図と CRUD 表には載せない。

| テーブル | 本来の用途 | このアプリでの扱い |
|:---------|:-----------|:-------------------|
| password_reset_tokens | パスワード再設定 | 再設定は作らない想定（features.md「確認中」、Q-03）。画面・ルートなし |
| failed_jobs | キューの失敗ジョブ記録 | キューを使わないため空のまま |
| personal_access_tokens | Sanctum の API トークン | 公開 API（F-19/F-20）はトークンを使わないため使わない |

---

## 3. CRUD 表

行は機能（F-xx）、列はテーブル。セルの記号: **C** = 作成、**R** = 参照、**U** = 更新、**D** = 削除。空欄 = その機能でそのテーブルへの操作なし。

**R には、画面に出すための参照に加えて、見える範囲・権限・重複の確認のための参照も含める**（その機能の処理が実際に読むテーブルをすべて書く）。見える範囲の確認（公開か、プライベートならメンバーか）は、チャンネルにひもづく機能のすべてで channels と channel_user を読む。

| F-ID | 機能 | users | channels | channel_user | messages |
|:-----|:-----|:-----:|:--------:|:------------:|:--------:|
| F-01 | 新規登録 | R・C | R ※5 | | |
| F-02 | ログイン | R | R ※5 | | |
| F-03 | ログアウト ※2 | | | | |
| F-04 | 共通の枠（上部バー・サイドバー） | R | R | R | |
| F-05 | チャンネル一覧の表示 | R | R | R | |
| F-06 | チャンネルの作成 | | R・C | R・C ※3 | |
| F-07 | チャンネルの編集 | | R・U | R | |
| F-08 | チャンネルの削除 | | R・D | R・D | D |
| F-09 | メンバーの一覧表示 | R | R | R | |
| F-10 | メンバーの追加 | R | R | R・C | |
| F-11 | メンバーを外す | R | R | R・D | |
| F-12 | メッセージの一覧表示 | R | R | R | R |
| F-13 | メッセージの投稿 | | R | R | C |
| F-14 | メッセージの編集（返信を含む） | | R | R | R・U |
| F-15 | メッセージの削除（返信を含む） | | R | R | R・U ※4 |
| F-16 | スレッドの表示 | R | R | R | R |
| F-17 | 返信の投稿 | | R | R | R・C |
| F-18 | メッセージの検索 | R | R | R | R |
| F-19 | 公開 API：公開チャンネルの一覧 | | R | | |
| F-20 | 公開 API：公開チャンネルのメッセージ一覧 | R | R | | R |
| F-21 | 見られる範囲の制御 | R | R | R | |
| F-22 | 初期データの投入 | C | C | C | C |

> ※2 **F-03 はセッション操作のみ**のため、ドメインテーブルへの操作なし。全列空欄。
>
> ※3 **F-06 の channel_user は、公開・プライベートを問わず** 作成者をメンバーとして登録する（spec §3-2「チャンネルを作った人はそのチャンネルのメンバーになる」）。公開チャンネルでも作成者の行は作られる。ただし「見られるか」の判定には使わない（公開チャンネルはログイン済みの全員が参照できるため）。
>
> ※4 **F-15 は D（物理削除）ではなく U（ソフトデリート）**。`deleted_at` を更新して行を残す（設計決定：案 A）。削除後も返信からの参照と返信件数のカウントを維持するため（A-06、Q-19）。
>
> ※5 **F-01・F-02 の channels は、成功後のリダイレクト先を決めるための参照**。先頭チャンネル（`id` 昇順の最初の行）を読む（`permissions-api.md` §2 ※2）。
