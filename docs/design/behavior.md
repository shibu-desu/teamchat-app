# チームチャットアプリ 状態遷移・シーケンス・例外方針

根拠の書き方: `spec §` は `docs/spec.md` の節、`*.html` は `mockup/` の画面、`DG §` は `mockup/design-guide.md` の節、`Q-xx` / `A-xx` は `questions.md` の確認事項・回答番号。

---

## アーキテクチャ

Laravel の MVC（Model / View / Controller）の標準構成に乗せる。クラス図は作らない（README.md）。

---

## 1. 状態遷移図

対象: **メッセージ**（返信も同じ遷移をたどる）（Q-18）

```mermaid
stateDiagram-v2
    [*] --> 通常 : 投稿（F-13 / F-17）
    通常 --> 編集済み : 編集（F-14）\ndb: edited_at を更新
    通常 --> 削除済み : 削除（F-15）\ndb: deleted_at を更新
    編集済み --> 編集済み : 再編集（F-14）\ndb: edited_at を更新
    編集済み --> 削除済み : 削除（F-15）\ndb: deleted_at を更新
```

**状態の定義**

| 状態 | 条件（messages テーブル） | 画面表示 |
|:-----|:--------------------------|:---------|
| 通常 | `edited_at` = NULL かつ `deleted_at` = NULL | 本文をそのまま表示 |
| 編集済み | `edited_at` ≠ NULL かつ `deleted_at` = NULL | 本文の後に「編集済み」を表示（channel-show.html）|
| 削除済み | `deleted_at` ≠ NULL | 本文に関わらず「このメッセージは削除されました」を表示（channel-show.html）|

根拠: spec §3-4・Q-18・data.md（deleted_at / edited_at の定義）・channel-show.html（msg--deleted・msg__edited）

**注**

- 削除済み状態からの遷移はない。編集・再削除の操作は UI に出さない（channel-show.html: `msg--deleted` に操作ボタンなし）。
- 行は削除しない（案 A）。返信からの参照と返信件数のカウントは削除後も維持する（A-06・Q-19）。

---

## 2. シーケンス図

代表: **「返信が付いたメッセージを、書いた本人が削除する」**

```mermaid
sequenceDiagram
    actor 投稿者
    participant Browser as ブラウザ
    participant Server as Laravel
    participant DB

    投稿者->>Browser: 削除ボタンを押す
    Browser->>Server: GET /channels/{channel}/messages/{message}/delete-confirm
    Server-->>Browser: 削除確認ページ（Q-15）
    投稿者->>Browser: 削除を確定する
    Browser->>Server: DELETE /channels/{channel}/messages/{message}
    Server->>Server: セッション確認（F-21）
    Server->>DB: SELECT * FROM messages WHERE id = {message}
    DB-->>Server: 行（deleted_at = NULL、user_id = 投稿者）
    Server->>Server: user_id が投稿者と一致するか確認（F-15）
    Server->>DB: UPDATE messages SET deleted_at = now() WHERE id = {message}
    DB-->>Server: 更新完了
    Server-->>Browser: 302 Redirect → GET /channels/{channel}
    Browser->>Server: GET /channels/{channel}
    Server->>DB: SELECT messages WHERE channel_id = {channel}<br/>（deleted_at の有無を問わず取得、返信を除く）
    DB-->>Server: メッセージ一覧（削除済み行含む）
    Server->>DB: COUNT replies WHERE parent_id IN（各メッセージの ID）
    DB-->>Server: 返信件数（deleted_at を問わずカウント、Q-19）
    Server-->>Browser: チャンネル画面
    Browser->>投稿者: 「削除されました」表示・返信3件のリンクは残る
```

根拠: spec §3-4・A-06・Q-15・Q-19・channel-show.html（msg--deleted・thread-link）

---

## 3. 例外方針

| 状況 | Web 画面での扱い | API での扱い | 根拠 |
|:-----|:----------------|:-------------|:-----|
| セッション切れ（ログインの有効期限切れ）でログイン必要な画面にアクセス | ログイン画面へリダイレクト（302） | 該当なし（API は認証不要） | F-21・A-09 |
| CSRF トークンの期限切れ（フォーム送信時） | 419 を返す（送信が弾かれる。ページを再読み込みして再送信が必要） | 該当なし（API は CSRF 保護対象外） | — |
| 見られないリソース ※1 | 404 | 404 | Q-09・Q-27・A-01 |
| 操作権限なし（他人のメッセージを編集・削除、他人のチャンネルを管理） ※2 | 403 | — | spec §3-2・spec §3-4 |
| 入力バリデーションエラー | 元の画面に戻してエラーメッセージを表示。入力済みの値は残す | — | screens.md §4・Q-29 |

**注**

> ※1 **「見られないリソース」は理由を問わず同一の 404 を返す。**
>
> - メンバーでないプライベートチャンネルへのアクセス
> - 存在しない channel / message へのアクセス
> - すでに削除されたチャンネルへのアクセス（F-08 はハードデリート）
>
> HTTP ステータス・レスポンス本文・ページの見た目をすべて同一にする。理由によって返しが変わると、差から存在の有無を推測できてしまい、404 にした意味がなくなるため（A-01「そういう部屋がある、ということ自体が分からない状態」）。
>
> Web: 単一の 404 ページ（文言・レイアウトとも共通）。  
> API: `{"message": "not found"}` のみ。

> ※2 **403 を使ってよいのは、リソースが表示済みの状態で操作だけを弾く場合に限る。**
>
> チャンネル画面（SC-04）を開いている状態で他人のメッセージを編集・削除しようとしたケース、チャンネル編集画面を直接 URL で開こうとした作成者以外のケースがこれに当たる。チャンネル自体が「見えるか見えないか」の段階では 403 を使わない（プライベートチャンネルの存在が分かるため）。
