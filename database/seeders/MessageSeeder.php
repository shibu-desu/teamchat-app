<?php

namespace Database\Seeders;

use App\Models\Channel;
use App\Models\Message;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * お披露目用のメッセージ（spec §5-4）。
 *
 * 文面と日時はモックアップに合わせて 2026年8月で固定する（Q-30）。
 * 検索画面の見本（佐藤 太郎で「リリース」を検索すると3件）がそのまま再現できるよう、
 * 「リリース」を含むのは search.html に出ている3件だけにしてある。
 *
 * 1件の形: [書いた人, 投稿日時, 本文, 追加の指定]
 * 追加の指定: edited（編集日時）・deleted（削除日時）・replies（返信。同じ形の配列）
 */
class MessageSeeder extends Seeder
{
    private array $users = [];

    public function run(): void
    {
        $this->users = [
            'sato' => User::where('email', 'sato@example.com')->firstOrFail(),
            'suzuki' => User::where('email', 'suzuki@example.com')->firstOrFail(),
            'takahashi' => User::where('email', 'takahashi@example.com')->firstOrFail(),
        ];

        foreach ($this->conversations() as $channelName => $messages) {
            $channel = Channel::where('name', $channelName)->firstOrFail();

            foreach ($messages as $message) {
                $this->post($channel, $message);
            }
        }
    }

    private function post(Channel $channel, array $data, ?Message $parent = null): void
    {
        [$author, $postedAt, $body, $options] = $data + [3 => []];

        $createdAt = Carbon::parse($postedAt);
        $editedAt = isset($options['edited']) ? Carbon::parse($options['edited']) : null;
        $deletedAt = isset($options['deleted']) ? Carbon::parse($options['deleted']) : null;

        $message = Message::forceCreate([
            'channel_id' => $channel->id,
            'user_id' => $this->users[$author]->id,
            'parent_id' => $parent?->id,
            'body' => $body,
            'edited_at' => $editedAt,
            'deleted_at' => $deletedAt,
            'created_at' => $createdAt,
            'updated_at' => max(array_filter([$createdAt, $editedAt, $deletedAt])),
        ]);

        foreach ($options['replies'] ?? [] as $reply) {
            $this->post($channel, $reply, $message);
        }
    }

    private function conversations(): array
    {
        return [
            '全体連絡' => [
                ['suzuki', '2026-08-10 09:00', '今週から新しいチャットアプリを試しに使い始めます。連絡は基本的にこちらでお願いします。', ['replies' => [
                    ['sato', '2026-08-10 09:15', '了解しました。メールでの連絡も少しずつこちらに移していきます。'],
                    ['takahashi', '2026-08-10 09:22', '承知しました。使い方で分からないことがあれば聞きます。'],
                ]]],
                ['takahashi', '2026-08-10 13:30', '会議室Bのプロジェクターが修理に出ています。今週は会議室Aを使ってください。'],
                ['suzuki', '2026-08-11 10:05', 'お盆休みの期間中は、問い合わせ窓口の対応時間が短くなります。詳しくは総務からの案内を確認してください。'],
                ['sato', '2026-08-11 16:40', '来月の全体会議は第2金曜の15時からです。議題があれば今月中に送ってください。'],
                ['takahashi', '2026-08-12 09:10', '本日10時から10時半まで、ネットワークの点検があります。その間は社内システムにつながりにくくなります。'],
                ['suzuki', '2026-08-12 10:45', '点検が終わりました。つながりにくい場合は、パソコンを再起動してみてください。'],
                ['sato', '2026-08-13 14:20', '健康診断の申し込みの締め切りは今週金曜です。まだの方はお早めにお願いします。'],
                ['sato', '2026-08-14 17:05', '9月リリースの社内向け案内文を、来週あたまに共有します。'],
                ['suzuki', '2026-08-17 08:50', '本日から通常の営業時間に戻ります。今週もよろしくお願いします。'],
                ['takahashi', '2026-08-18 12:00', '3階の給湯室の電子レンジが新しくなりました。'],
            ],
            '開発' => [
                ['suzuki', '2026-08-17 09:12', 'おはようございます。9月リリースの日程を今週中に確定させたいです。金曜の夕方までに、残っているタスクを各自共有してもらえますか。', ['replies' => [
                    ['sato', '2026-08-17 09:40', '了解です。金曜の昼までにまとめて共有します。'],
                    ['takahashi', '2026-08-17 10:00', '私の分は水曜中に書き出しておきます。'],
                ]]],
                ['takahashi', '2026-08-17 09:20', '承知しました。検索まわりの実装は木曜に終わる見込みです。', ['edited' => '2026-08-17 09:24']],
                ['sato', '2026-08-17 09:31', 'ありがとうございます。私はチャンネル管理画面のレビューを今日中に返します。'],
                ['takahashi', '2026-08-17 10:05', 'ステージング環境にログインできません。同じ症状の方はいますか。', ['deleted' => '2026-08-17 11:10', 'replies' => [
                    ['sato', '2026-08-17 10:12', 'こちらの環境でも同じ症状が出ました。ログインだけ失敗して、他の画面は問題ありません。'],
                    ['suzuki', '2026-08-17 10:48', '原因が分かりました。ステージングの設定ファイルの参照先が古いままでした。更新しておきます。'],
                    ['takahashi', '2026-08-17 11:02', '更新を確認しました。ログインできています。ありがとうございます。'],
                ]]],
                ['suzuki', '2026-08-17 10:48', 'ステージング環境でログインに失敗する件、原因が分かりました。設定ファイルの参照先が古いままでした。夕方までに直します。'],
                ['sato', '2026-08-17 11:15', '助かりました。手順書のほうも合わせて直しておきます。'],
                ['takahashi', '2026-08-17 13:40', '見積もりの件、来週の打ち合わせまでに数字を揃えておきます。必要な資料があれば教えてください。'],
                ['sato', '2026-08-17 14:32', 'ありがとうございます。前回と同じ様式で大丈夫です。こちらでも先週分の実績をまとめておきます。'],
                ['takahashi', '2026-08-18 09:05', '検索まわりの実装、予定どおり終わりました。レビューをお願いします。'],
                ['sato', '2026-08-18 10:20', '確認します。午後には返します。'],
            ],
            '雑談' => [
                ['takahashi', '2026-08-11 12:10', '駅前に新しいラーメン屋ができていました。今度行ってみます。'],
                ['suzuki', '2026-08-11 12:25', '気になっていました。感想を教えてください。'],
                ['sato', '2026-08-12 18:30', '週末は天気が良さそうですね。'],
                ['takahashi', '2026-08-13 12:05', 'ラーメン屋、行ってきました。あっさりしていておいしかったです。'],
                ['suzuki', '2026-08-13 15:00', 'お土産のお菓子を休憩室のテーブルに置いておきます。どうぞ。'],
                ['sato', '2026-08-13 15:12', 'ありがとうございます。いただきます。'],
                ['takahashi', '2026-08-14 09:30', '最近、朝に散歩を始めました。頭がすっきりします。'],
                ['sato', '2026-08-14 12:40', '散歩いいですね。私は自転車で通勤しています。'],
                ['suzuki', '2026-08-17 12:15', '休みの間に海へ行ってきました。人が多かったです。'],
                ['takahashi', '2026-08-18 17:45', '来週のチームの食事会、お店の候補をいくつか探しておきます。'],
            ],
            '採用プロジェクト' => [
                ['sato', '2026-08-11 15:00', '中途採用の募集要項の下書きを作りました。ご意見ください。'],
                ['suzuki', '2026-08-11 16:20', '拝見しました。仕事内容の欄をもう少し具体的にすると良さそうです。'],
                ['suzuki', '2026-08-12 11:20', '面談の日程調整、リリース週は避けてもらえると助かります。'],
                ['sato', '2026-08-12 13:05', '了解です。9月の第2週以降で候補日を出します。'],
            ],
        ];
    }
}
