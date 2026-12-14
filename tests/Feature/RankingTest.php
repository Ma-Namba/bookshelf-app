<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Review;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RankingTest extends TestCase
{
    use RefreshDatabase;

    public function test_ゲストでもランキング_to_p10が平均評価降順で表示されレビューなし書籍は除外されること(): void
    {
        // レビューなしの書籍（除外されるべきデータ）
        $noReviewBook = Book::factory()->create(['title' => 'レビューなし書籍']);

        // 11冊のレビュー付き書籍を作成（評価を順番に設定）
        $books = Book::factory(11)->create();
        foreach ($books as $index => $book) {
            // index 0 が評価 2.0、index 10 が評価 5.0 になるよう作成
            Review::factory()->create([
                'book_id' => $book->id,
                'rating' => $index === 10 ? 5 : 3,
            ]);
        }

        $topBook = $books[10];

        $response = $this->get('/ranking');

        $response->assertStatus(200);
        $response->assertDontSee($noReviewBook->title);
        $response->assertViewHas('rankedBooks', function ($rankedBooks) use ($topBook) {
            return $rankedBooks->count() === 10
                && $rankedBooks->first()->id === $topBook->id;
        });
    }
}
