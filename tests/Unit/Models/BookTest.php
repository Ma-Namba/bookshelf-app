<?php

namespace Tests\Unit\Models;

use App\Models\Book;
use App\Models\Favorite;
use App\Models\Genre;
use App\Models\ReadingPlan;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class BookTest extends TestCase
{
    use RefreshDatabase;

    public function test_リレーションが正しく取得できること(): void
    {
        $book = Book::factory()->create();
        $genre = Genre::factory()->create();
        $book->genres()->attach($genre->id);

        Review::factory()->create(['book_id' => $book->id]);
        Favorite::create(['user_id' => $book->user_id, 'book_id' => $book->id]);
        ReadingPlan::factory()->create(['book_id' => $book->id]);

        $this->assertInstanceOf(User::class, $book->user);
        $this->assertInstanceOf(Genre::class, $book->genres->first());
        $this->assertInstanceOf(Review::class, $book->reviews->first());
        $this->assertInstanceOf(Favorite::class, $book->favorites->first());
        $this->assertInstanceOf(ReadingPlan::class, $book->readingPlans->first());
    }

    public function test_publication_dateが_carbonインスタンスにキャストされること(): void
    {
        $book = Book::factory()->create([
            'publication_date' => '2026-01-01',
        ]);

        $this->assertInstanceOf(Carbon::class, $book->publication_date);
    }
}
