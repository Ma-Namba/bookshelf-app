<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Genre;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Tests\TestCase;

class ReadingReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_マイ読書レポートでユーザー固有の統計・評価分布・TOP5が正しく集計されること(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $genreTech = Genre::factory()->create(['name' => '技術書']);
        $genreNovel = Genre::factory()->create(['name' => '小説']);

        $book1 = Book::factory()->create(['title' => '書籍A']);
        $book1->genres()->attach($genreTech->id);

        $book2 = Book::factory()->create(['title' => '書籍B']);
        $book2->genres()->attach($genreNovel->id);

        $book3 = Book::factory()->create(['title' => '書籍C']);
        $book3->genres()->attach($genreTech->id);

        // ログインユーザーのレビュー（計4件・ユニーク冊数は3冊・平均評価 (5+5+4+2)/4 = 4.0）
        // 同一書籍（book1）への複数回レビュー（重複許容）
        Review::factory()->create(['user_id' => $user->id, 'book_id' => $book1->id, 'rating' => 5]);
        Review::factory()->create(['user_id' => $user->id, 'book_id' => $book1->id, 'rating' => 4]);
        // book2 は評価5（book1 の評価5と同率だが book_id が大きいため2位になるべき）
        Review::factory()->create(['user_id' => $user->id, 'book_id' => $book2->id, 'rating' => 5]);
        // book3 は評価2（★4未満のため高評価TOP5には含まれない）
        Review::factory()->create(['user_id' => $user->id, 'book_id' => $book3->id, 'rating' => 2]);

        // 他人のレビュー（集計に含まれないこと）
        Review::factory()->create(['user_id' => $otherUser->id, 'book_id' => $book3->id, 'rating' => 1]);

        $response = $this->actingAs($user)->get('/reports');

        $response->assertStatus(200)
            ->assertViewHas('stats', function (array $stats) use ($book1, $book2, $genreTech, $genreNovel) {
                // 1. 基本サマリー検証（ユニーク読了冊数は3冊）
                $summaryValid = $stats['summary']['total_reviews'] === 4
                    && $stats['summary']['books_read'] === 3
                    && $stats['summary']['average_rating'] === 4.0;

                // 2. 評価分布検証（Collection型・★1〜★5の件数：[0, 1, 0, 1, 2]）
                $distValid = $stats['rating_distribution'] instanceof Collection
                    && $stats['rating_distribution']->all() === array(0, 1, 0, 1, 2);


                // 3. 高評価書籍TOP5検証（重複許容・評価降順・同率ID昇順：[book1(★5), book2(★5), book1(★4)]）
                $topBooks = $stats['top_rated_books'];
                $topBooksValid = count($topBooks) === 3
                    && $topBooks[0]['id'] === $book1->id && $topBooks[0]['rating'] === 5
                    && $topBooks[1]['id'] === $book2->id && $topBooks[1]['rating'] === 5
                    && $topBooks[2]['id'] === $book1->id && $topBooks[2]['rating'] === 4;

                // 4. ジャンル別評価傾向TOP5検証（小説: 5.0 が1位、技術書: (5+4+2)/3 = 3.7 が2位）
                $genres = $stats['genre_ratings'];
                $genresValid = count($genres) === 2
                    && $genres[0]['id'] === $genreNovel->id && $genres[0]['average_rating'] === 5.0
                    && $genres[1]['id'] === $genreTech->id && $genres[1]['average_rating'] === 3.7;

                return $summaryValid && $distValid && $topBooksValid && $genresValid;
            });
    }

    public function test_レビューが0件のユーザーでもマイ読書レポートがエラーなく表示されること(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/reports')
            ->assertStatus(200)
            ->assertSee('4星以上の書籍がありません')
            ->assertSee('ジャンルが設定された書籍のレビューがありません');
    }
}
