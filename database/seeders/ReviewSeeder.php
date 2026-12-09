<?php

namespace Database\Seeders;

use App\Models\Book;
use App\Models\Review;
use App\Models\User;
use Illuminate\Database\Seeder;

class ReviewSeeder extends Seeder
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

        // 評価別コメントテンプレート
        $commentTemplates = [
            5 => ['素晴らしい本でした！', '人生が変わりました。', '何度も読み返しています。'],
            4 => ['とても参考になりました。', '読みやすくておすすめです。', '期待通りの内容でした。'],
            3 => ['普通でした。', '可もなく不可もなく。', '期待したほどではなかった。'],
            2 => ['少し期待外れでした。', '内容が薄い印象。', 'もう少し深掘りしてほしかった。'],
            1 => ['残念ながら合いませんでした。', '期待と違いました。'],
        ];

        // ★ratingの下限は 3【応用】1 に変更
        $minRating = 3;

        // 11冊の書籍に対する件数配分（合計32件：3件×10冊 + 2件×1冊 = 32件）
        $countsPerBook = [3, 3, 3, 3, 3, 3, 3, 3, 3, 3, 2];

        foreach ($books as $index => $book) {
            // ★固定配列から取得【応用】$countPerBook[$index]??3->rand(2, 4) に変更
            $reviewCount = $countsPerBook[$index] ?? 3;

            // 指定件数分のユーザーを重複なくランダム選出
            $reviewers = $users->random($reviewCount);

            foreach ($reviewers as $reviewer) {
                $rating = rand($minRating, 5);
                $comments = $commentTemplates[$rating];

                Review::create([
                    'user_id' => $reviewer->id,
                    'book_id' => $book->id,
                    'rating' => $rating,
                    'comment' => $comments[array_rand($comments)],
                ]);
            }
        }
    }
}
