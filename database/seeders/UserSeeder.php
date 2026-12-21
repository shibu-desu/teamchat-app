<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * お披露目用のアカウント3つ（spec §5-4。内容は固定）。
 */
class UserSeeder extends Seeder
{
    public function run(): void
    {
        $users = [
            ['name' => '佐藤 太郎', 'email' => 'sato@example.com'],
            ['name' => '鈴木 花子', 'email' => 'suzuki@example.com'],
            ['name' => '高橋 健', 'email' => 'takahashi@example.com'],
        ];

        foreach ($users as $user) {
            User::create([
                ...$user,
                'password' => 'password',
            ]);
        }
    }
}
