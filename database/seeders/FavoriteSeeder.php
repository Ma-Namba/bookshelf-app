<?php

namespace Database\Seeders;

use App\Models\Book;
use App\Models\User;
use Illuminate\Database\Seeder;

class FavoriteSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $users = User::all();
        $books = Book::all();

        if ($users->isEmpty() || $books->isEmpty()) {
            throw new \RuntimeException('先にUserSeederとBookSeederを実行してください。');
        }

        // 書籍総数が5冊未満の場合でもエラーにならないよう上限を調整
        $maxCount = min(5, $books->count());
        $minCount = min(3, $maxCount);

        // 各ユーザーにデータを繰り返し入力
        foreach ($users as $user) {
            // 3〜5冊を重複なくランダム抽出し、IDの配列を取得
            $favoriteBookIds = $books->random(rand($minCount, $maxCount))->pluck('id');

            // 既存のデータを消さず、重複を避けて中間テーブルに登録
            $user->favoriteBooks()->syncWithoutDetaching($favoriteBookIds);
        }

    }
}
