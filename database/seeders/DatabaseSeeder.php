<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * お披露目用の初期データ（F-22、spec §5-4）。
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            UserSeeder::class,
            ChannelSeeder::class,
            MessageSeeder::class,
        ]);
    }
}
