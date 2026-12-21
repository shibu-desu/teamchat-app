<?php

namespace Database\Seeders;

use App\Models\Channel;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * お披露目用のチャンネル4つ（spec §5-4）。
 *
 * 作成者は公開・プライベートを問わず channel_user に入れる（data.md §2 channel_user）。
 * ログイン直後に開く先頭チャンネルが「全体連絡」になるよう、この順で作る（Q-04）。
 */
class ChannelSeeder extends Seeder
{
    public function run(): void
    {
        $channels = [
            ['name' => '全体連絡', 'description' => '全員に共有したいこと', 'is_private' => false, 'owner' => 'suzuki@example.com', 'members' => []],
            ['name' => '開発', 'description' => '開発に関する相談と報告', 'is_private' => false, 'owner' => 'sato@example.com', 'members' => []],
            ['name' => '雑談', 'description' => 'なんでもどうぞ', 'is_private' => false, 'owner' => 'takahashi@example.com', 'members' => []],
            ['name' => '採用プロジェクト', 'description' => '採用まわりの進行', 'is_private' => true, 'owner' => 'sato@example.com', 'members' => ['suzuki@example.com']],
        ];

        foreach ($channels as $data) {
            $owner = User::where('email', $data['owner'])->firstOrFail();

            $channel = Channel::create([
                'name' => $data['name'],
                'description' => $data['description'],
                'is_private' => $data['is_private'],
                'owner_id' => $owner->id,
            ]);

            $memberIds = User::whereIn('email', $data['members'])->pluck('id');
            $channel->members()->attach($memberIds->prepend($owner->id));
        }
    }
}
