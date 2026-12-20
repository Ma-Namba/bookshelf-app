<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Genre;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookTest extends TestCase
{
    use RefreshDatabase;

    public function test_書籍一覧画面にページネーション10件で表示されること(): void
    {
        $genre = Genre::factory()->create();
        $books = Book::factory(11)->create();
        $books->each(fn (Book $book) => $book->genres()->attach($genre->id));

        $response = $this->get('/books');

        $response->assertStatus(200);
        // 1ページ目は10件まで表示されるため、11件目のタイトルは1ページ目に含まれない（またはページネーションリンクが存在する）
        $response->assertViewHas('books', fn ($paginator) => $paginator->count() === 10 && $paginator->total() === 11);
    }

    public function test_書籍詳細画面が表示されること(): void
    {
        $book = Book::factory()->create();
        $genre = Genre::factory()->create();
        $book->genres()->attach($genre->id);

        $response = $this->get("/books/{$book->id}");

        $response->assertStatus(200);
        $response->assertSee($book->title);
        $response->assertSee($book->author);
        $response->assertSee($genre->name);
    }

    public function test_ログイン済みユーザーが書籍を新規登録できること(): void
    {
        $user = User::factory()->create();
        $genres = Genre::factory(2)->create();

        $response = $this->actingAs($user)->post('/books', [
            'title' => 'テスト書籍タイトル',
            'author' => 'テスト著者',
            'isbn' => '9784000000001',
            'published_date' => '2026-01-01',
            'description' => 'テストの説明文です。',
            'image_url' => 'https://example.com',
            'genres' => $genres->pluck('id')->toArray(),
        ]);

        $response->assertRedirect('/books');
        $this->assertDatabaseHas('books', [
            'user_id' => $user->id,
            'title' => 'テスト書籍タイトル',
            'isbn' => '9784000000001',
        ]);

        $createdBook = Book::where('isbn', '9784000000001')->firstOrFail();
        $this->assertCount(2, $createdBook->genres);
    }

    public function test_書籍登録時にバリデーションエラーが発生すること(): void
    {
        $user = User::factory()->create();
        Book::factory()->create(['isbn' => '9784000000001']);

        // 1. 必須項目が空・ジャンル未選択（published_dateは任意項目となったため除外）
        $responseEmpty = $this->actingAs($user)->post('/books', [
            'title' => '',
            'author' => '',
            'isbn' => '',
            'genres' => [],
        ]);
        $responseEmpty->assertSessionHasErrors(['title', 'author', 'isbn', 'genres']); // ← 'published_date' を削除

        // 2. ISBN重複・不正な日付・不正なURL
        $responseInvalid = $this->actingAs($user)->post('/books', [
            'title' => 'タイトル',
            'author' => '著者',
            'isbn' => '9784000000001',
            'published_date' => 'not-a-date',
            'image_url' => 'not-a-url',
            'genres' => [99999],
        ]);
        $responseInvalid->assertSessionHasErrors(['isbn', 'published_date', 'image_url', 'genres.0']);
    }

    public function test_書籍作成者が自身の書籍を更新および削除できること(): void
    {
        $user = User::factory()->create();
        $book = Book::factory()->create([
            'user_id' => $user->id,
            'isbn' => '9784000000002',
        ]);
        $genre = Genre::factory()->create();

        // 1. 更新（自身のISBNは重複エラーにならず通ること）
        $updateResponse = $this->actingAs($user)->put("/books/{$book->id}", [
            'title' => '更新後のタイトル',
            'author' => '更新後の著者',
            'isbn' => '9784000000002',
            'published_date' => '2026-02-01',
            'description' => '更新後の説明',
            'image_url' => null,
            'genres' => [$genre->id],
        ]);

        $updateResponse->assertRedirect("/books/{$book->id}");
        $this->assertDatabaseHas('books', [
            'id' => $book->id,
            'title' => '更新後のタイトル',
        ]);

        // 2. 削除
        $deleteResponse = $this->actingAs($user)->delete("/books/{$book->id}");

        $deleteResponse->assertRedirect('/books');
        $this->assertDatabaseMissing('books', [
            'id' => $book->id,
        ]);
    }

    public function test_他のユーザーは書籍の編集画面表示・更新・削除ができず403エラーになること(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $book = Book::factory()->create(['user_id' => $owner->id]);
        $genre = Genre::factory()->create();

        // 1. 編集画面表示（GET）
        $this->actingAs($otherUser)
            ->get("/books/{$book->id}/edit")
            ->assertForbidden();

        // 2. 更新処理（PUT）
        $this->actingAs($otherUser)
            ->put("/books/{$book->id}", [
                'title' => '不正な書き換え',
                'author' => '不正な著者',
                'isbn' => $book->isbn,
                'published_date' => '2026-01-01',
                'genres' => [$genre->id],
            ])
            ->assertForbidden();

        $this->assertDatabaseHas('books', [
            'id' => $book->id,
            'title' => $book->title,
        ]);

        // 3. 削除処理（DELETE）
        $this->actingAs($otherUser)
            ->delete("/books/{$book->id}")
            ->assertForbidden();

        $this->assertDatabaseHas('books', [
            'id' => $book->id,
        ]);
    }
}
