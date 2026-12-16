<?php

namespace Tests\Feature\Api\V1;

use App\Models\Book;
use App\Models\Favorite;
use App\Models\Genre;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_p01_書籍一覧_ap_iで検索とジャンル絞り込みおよびページネーションができること(): void
    {
        $targetGenre = Genre::factory()->create(['name' => '技術書']);
        $otherGenre = Genre::factory()->create(['name' => '小説']);

        $targetBook = Book::factory()->create([
            'title' => 'Laravel実践ガイド',
            'author' => '山田太郎',
        ]);
        $targetBook->genres()->attach($targetGenre->id);
        Review::factory()->create(['book_id' => $targetBook->id, 'rating' => 5]);
        Review::factory()->create(['book_id' => $targetBook->id, 'rating' => 3]);

        $otherBook = Book::factory()->create([
            'title' => '吾輩は猫である',
            'author' => '夏目漱石',
        ]);
        $otherBook->genres()->attach($otherGenre->id);

        // 1. 全件取得とJSON構造（ジャンル・平均評価・レビュー件数）の検証
        $response = $this->getJson('/api/v1/books?per_page=1');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    '*' => [
                        'id',
                        'title',
                        'author',
                        'isbn',
                        'published_date',
                        'genres' => [
                            '*' => ['id', 'name'],
                        ],
                        'reviews_avg_rating',
                        'reviews_count',
                    ],
                ],
                'links',
                'meta',
            ])
            ->assertJsonPath('meta.per_page', 1)
            ->assertJsonPath('meta.total', 2);

        // 2. キーワード検索・ジャンル絞り込みの検証
        $filteredResponse = $this->getJson("/api/v1/books?keyword=Laravel&genre_id={$targetGenre->id}");

        $filteredResponse->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $targetBook->id)
            ->assertJsonPath('data.0.reviews_avg_rating', 4)
            ->assertJsonPath('data.0.reviews_count', 2);

        // 3. 不正な検索パラメータ時のバリデーションエラー検証
        $this->getJson('/api/v1/books?genre_id=99999')
            ->assertStatus(422)
            ->assertJsonValidationErrors(['genre_id']);

        // 4. per_page未指定時はデフォルト20件になること
        $this->getJson('/api/v1/books')
            ->assertStatus(200)
            ->assertJsonPath('meta.per_page', 20);
    }

    public function test_a_p02_書籍詳細_ap_iでジャンルとレビュー付きの詳細が取得でき存在しない_i_dは404になること(): void
    {
        $reviewer = User::factory()->create(['name' => 'レビュアー太郎']);
        $book = Book::factory()->create(['title' => '詳細テスト本']);
        $genre = Genre::factory()->create(['name' => 'ビジネス']);
        $book->genres()->attach($genre->id);

        Review::factory()->create([
            'user_id' => $reviewer->id,
            'book_id' => $book->id,
            'rating' => 5,
            'comment' => '非常に参考になりました。',
        ]);

        // 1. 正常系
        $response = $this->getJson("/api/v1/books/{$book->id}");

        $response->assertStatus(200)
            ->assertJsonPath('data.id', $book->id)
            ->assertJsonPath('data.title', '詳細テスト本')
            ->assertJsonPath('data.genres.0.name', 'ビジネス')
            ->assertJsonPath('data.reviews.0.user_name', 'レビュアー太郎')
            ->assertJsonPath('data.reviews.0.rating', 5)
            ->assertJsonPath('data.reviews.0.comment', '非常に参考になりました。');

        // 2. 存在しないID（404）
        $this->getJson('/api/v1/books/99999')
            ->assertStatus(404)
            ->assertExactJson([
                'error' => '書籍が見つかりませんでした。',
            ]);
    }

    public function test_a_p03_書籍登録_ap_iで新規登録できバリデーションエラー時は日本語メッセージが返ること(): void
    {
        $user = User::factory()->create();
        $genre = Genre::factory()->create();

        // 1. 正常系（201 Created）
        $response = $this->postJson('/api/v1/books', [
            'user_id' => $user->id,
            'title' => 'API新規登録書籍',
            'author' => 'API著者',
            'isbn' => '9784000000010',
            'published_date' => '2026-03-01',
            'description' => 'APIからの登録テスト',
            'image_url' => 'https://example.com',
            'genres' => [$genre->id],
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.title', 'API新規登録書籍');

        $this->assertDatabaseHas('books', [
            'isbn' => '9784000000010',
            'title' => 'API新規登録書籍',
        ]);

        // 2. 異常系（422＋日本語エラーメッセージ）
        $errorResponse = $this->postJson('/api/v1/books', [
            'user_id' => 99999,
            'title' => '',
            'author' => '',
            'isbn' => '123',
            'published_date' => 'invalid-date',
            'genres' => [],
        ]);

        $errorResponse->assertStatus(422)
            ->assertJsonValidationErrors(['user_id', 'title', 'author', 'isbn', 'published_date', 'genres']);

        // 日本語の属性名（登録者ID / タイトル等）が含まれていることを確認
        $errors = $errorResponse->json('errors');
        $this->assertStringContainsString('タイトル', $errors['title'][0]);
    }

    public function test_a_p04_書籍更新_ap_iで更新でき自身の_isb_nは重複除外され存在しない_i_dは404になること(): void
    {
        $user = User::factory()->create();
        $book = Book::factory()->create([
            'user_id' => $user->id,
            'isbn' => '9784000000020',
        ]);
        $genre = Genre::factory()->create();

        // 1. 正常系（自身のISBNのまま更新可能・200 OK）
        $response = $this->putJson("/api/v1/books/{$book->id}", [
            'user_id' => $user->id,
            'title' => 'API更新後タイトル',
            'author' => 'API更新後著者',
            'isbn' => '9784000000020',
            'published_date' => '2026-04-01',
            'description' => null,
            'image_url' => null,
            'genres' => [$genre->id],
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('data.title', 'API更新後タイトル');

        $this->assertDatabaseHas('books', [
            'id' => $book->id,
            'title' => 'API更新後タイトル',
        ]);

        // 2. 存在しないID（404）
        $this->putJson('/api/v1/books/99999', [
            'user_id' => $user->id,
            'title' => '存在しない本',
            'author' => '著者',
            'isbn' => '9784000000099',
            'published_date' => '2026-04-01',
            'genres' => [$genre->id],
        ])
            ->assertStatus(404)
            ->assertExactJson([
                'error' => '書籍が見つかりませんでした。',
            ]);
    }

    public function test_a_p05_書籍削除_ap_iで書籍と関連データが削除され204が返ること(): void
    {
        $user = User::factory()->create();
        $book = Book::factory()->create(['user_id' => $user->id]);
        $genre = Genre::factory()->create();
        $book->genres()->attach($genre->id);

        $review = Review::factory()->create(['user_id' => $user->id, 'book_id' => $book->id]);
        Favorite::create(['user_id' => $user->id, 'book_id' => $book->id]);

        $response = $this->deleteJson("/api/v1/books/{$book->id}");

        $response->assertNoContent();
        $this->assertDatabaseMissing('books', ['id' => $book->id]);
        $this->assertDatabaseMissing('book_genre', ['book_id' => $book->id]);
        $this->assertDatabaseMissing('reviews', ['id' => $review->id]);
        $this->assertDatabaseMissing('favorites', ['book_id' => $book->id]);
    }
}
