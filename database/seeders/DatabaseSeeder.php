<?php

namespace Database\Seeders;

// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            UserSeeder::class,        // 1. 親（ユーザー）
            GenreSeeder::class,       // 2. 親（ジャンル）
            BookSeeder::class,        // 3. 子（書籍 ＋ book_genre中間テーブル）
            ReviewSeeder::class,      // 4. 子（レビュー）
            FavoriteSeeder::class,    // 5. 中間（お気に入り）
            ReviewLikeSeeder::class,  // 6. 中間（レビューいいね）
            // ReadingPlanSeeder::class, // 7. 子（読書計画）
        ]);
    }
}
