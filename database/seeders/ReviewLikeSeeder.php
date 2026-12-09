<?php

namespace Database\Seeders;

use App\Models\Review;
use App\Models\User;
use Illuminate\Database\Seeder;

class ReviewLikeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $users = User::all();
        $reviews = Review::all();

        if ($users->isEmpty() || $reviews->isEmpty()) {
            throw new \RuntimeException('先にUserSeederとReviewSeederを実行してください。');
        }

        // ユーザー数が3未満の場合でもエラーにならないよう上限を調整
        $maxCount = min(3, $users->count());

        // 各レビューに0~3のユーザーがいいねを繰り返し入力
        foreach ($reviews as $review) {
            $likeCount = rand(0, $maxCount);

            // 0件の場合はスキップ（無駄な処理とエラーを防止）
            if ($likeCount === 0) {
                continue;
            }

            // 1〜3人のユーザーを重複なくランダム抽出し、IDの配列を取得
            $userIds = $users->random($likeCount)->pluck('id');

            // 既存のデータを消さず、重複を避けて中間テーブルに登録
            $review->likedByUsers()->syncWithoutDetaching($userIds);
        }
    }
}
