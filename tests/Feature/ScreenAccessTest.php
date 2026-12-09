<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Genre;
use App\Models\Review;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ScreenAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_公開画面に未認証で正常にアクセスできること(): void
    {
        $book = Book::factory()->create();

        $this->get('/')->assertStatus(200);
        $this->get('/books')->assertStatus(200);
        $this->get("/books/{$book->id}")->assertStatus(200);
        $this->get('/ranking')->assertStatus(200);
        $this->get('/login')->assertStatus(200);
        $this->get('/register')->assertStatus(200);
    }

    public function test_未認証ユーザーが認証必須ページにアクセスするとログイン画面にリダイレクトされること(): void
    {
        $book = Book::factory()->create();
        $genre = Genre::factory()->create();
        $review = Review::factory()->create();

        $protectedUrls = [
            '/books/create',
            "/books/{$book->id}/edit",
            '/genres',
            '/genres/create',
            "/genres/{$genre->id}",
            "/genres/{$genre->id}/edit",
            "/reviews/{$review->id}/edit",
            '/favorites',
        ];

        foreach ($protectedUrls as $url) {
            $this->get($url)->assertRedirect('/login');
        }
    }
}
