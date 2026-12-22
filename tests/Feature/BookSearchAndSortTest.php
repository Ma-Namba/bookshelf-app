<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Genre;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookSearchAndSortTest extends TestCase
{
    use RefreshDatabase;

    public function test_キーワード検索でタイトルまたは著者に部分一致する書籍のみ表示されること(): void
    {
        $matchTitle = Book::factory()->create(['title' => 'Laravel実践入門', 'author' => '佐藤一郎']);
        $matchAuthor = Book::factory()->create(['title' => 'PHP設計ガイド', 'author' => 'Laravel太郎']);
        $unmatched = Book::factory()->create(['title' => 'Rubyの基礎', 'author' => '鈴木花子']);

        $response = $this->get('/books?keyword=Laravel');

        $response->assertStatus(200)
            ->assertSee($matchTitle->title)
            ->assertSee($matchAuthor->title)
            ->assertDontSee($unmatched->title);
    }

    public function test_ジャンルフィルタで選択したジャンルの書籍のみ表示されること(): void
    {
        $targetGenre = Genre::factory()->create(['name' => '技術書']);
        $otherGenre = Genre::factory()->create(['name' => '小説']);

        $targetBook = Book::factory()->create(['title' => '技術の本']);
        $targetBook->genres()->attach($targetGenre->id);

        $otherBook = Book::factory()->create(['title' => '小説の本']);
        $otherBook->genres()->attach($otherGenre->id);

        $response = $this->get("/books?genre={$targetGenre->id}");

        $response->assertStatus(200)
            ->assertSee($targetBook->title)
            ->assertDontSee($otherBook->title);
    }

    public function test_検索条件を指定した状態でページネーションリンクに検索パラメータが維持されること(): void
    {
        $genre = Genre::factory()->create();
        $books = Book::factory(11)->create(['title' => 'Laravelテスト本']);
        $books->each(fn (Book $book) => $book->genres()->attach($genre->id));

        $response = $this->get("/books?keyword=Laravel&genre={$genre->id}&sort=title");

        $response->assertStatus(200)
            ->assertViewHas('books', function ($paginator) use ($genre) {
                $page2Url = $paginator->url(2);

                return str_contains($page2Url, 'keyword=Laravel')
                    && str_contains($page2Url, "genre={$genre->id}")
                    && str_contains($page2Url, 'sort=title');
            });
    }

    public function test_指定した並び順で書籍が正しくソートされること(): void
    {
        $bookOld = Book::factory()->create([
            'title' => 'B_古い本',
            'created_at' => now()->subDays(2),
        ]);
        $bookMid = Book::factory()->create([
            'title' => 'C_中間の本',
            'created_at' => now()->subDay(),
        ]);
        $bookNew = Book::factory()->create([
            'title' => 'A_新しい本',
            'created_at' => now(),
        ]);

        // 1. newest（新しい順）
        $this->get('/books?sort=newest')
            ->assertViewHas('books', fn ($books) => $books->pluck('id')->all() === [$bookNew->id, $bookMid->id, $bookOld->id]);

        // 2. oldest（古い順）
        $this->get('/books?sort=oldest')
            ->assertViewHas('books', fn ($books) => $books->pluck('id')->all() === [$bookOld->id, $bookMid->id, $bookNew->id]);

        // 3. title（タイトル昇順）
        $this->get('/books?sort=title')
            ->assertViewHas('books', fn ($books) => $books->pluck('id')->all() === [$bookNew->id, $bookOld->id, $bookMid->id]);

        // 4. rating（評価が高い順・レビューなしは最後・同率はID昇順）
        // $bookNew: レビューなし（最後になるべき）
        // $bookOld: 平均評価 4.0（IDが小さいので同率1位）
        // $bookMid: 平均評価 4.0（IDが大きいので同率2位）
        Review::factory()->create(['book_id' => $bookOld->id, 'rating' => 4]);
        Review::factory()->create(['book_id' => $bookMid->id, 'rating' => 4]);

        $this->get('/books?sort=rating')
            ->assertViewHas('books', fn ($books) => $books->pluck('id')->all() === [$bookOld->id, $bookMid->id, $bookNew->id]);
    }

    public function test_未認証ユーザーと他人の書籍に対する編集・削除が適切に拒否されること(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $book = Book::factory()->create(['user_id' => $owner->id]);
        $genre = Genre::factory()->create();

        // 1. 未認証ユーザー（ゲスト）はログイン画面へリダイレクトされること
        $this->put("/books/{$book->id}", [
            'title' => 'ゲスト更新',
            'author' => '著者',
            'isbn' => $book->isbn,
            'genres' => [$genre->id],
        ])->assertRedirect('/login');

        $this->delete("/books/{$book->id}")
            ->assertRedirect('/login');

        // 2. ログイン済みの他人は 403 Forbidden でブロックされること
        $this->actingAs($otherUser)
            ->get("/books/{$book->id}/edit")
            ->assertForbidden();

        $this->actingAs($otherUser)
            ->put("/books/{$book->id}", [
                'title' => '他人更新',
                'author' => '著者',
                'isbn' => $book->isbn,
                'genres' => [$genre->id],
            ])
            ->assertForbidden();

        $this->actingAs($otherUser)
            ->delete("/books/{$book->id}")
            ->assertForbidden();

        $this->assertDatabaseHas('books', ['id' => $book->id]);
    }
}
