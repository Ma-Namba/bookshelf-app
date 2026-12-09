<?php

namespace Tests\Unit\Models;

use App\Models\Book;
use App\Models\Favorite;
use App\Models\ReadingPlan;
use App\Models\Review;
use App\Models\ReviewLike;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserTest extends TestCase
{
    use RefreshDatabase;

    public function test_リレーションが正しく取得できること(): void
    {
        $user = User::factory()->create();
        $book = Book::factory()->create(['user_id' => $user->id]);
        $review = Review::factory()->create(['user_id' => $user->id, 'book_id' => $book->id]);

        Favorite::create(['user_id' => $user->id, 'book_id' => $book->id]);
        ReviewLike::create(['user_id' => $user->id, 'review_id' => $review->id]);
        ReadingPlan::factory()->create(['user_id' => $user->id, 'book_id' => $book->id]);

        $this->assertInstanceOf(Book::class, $user->books->first());
        $this->assertInstanceOf(Review::class, $user->reviews->first());
        $this->assertInstanceOf(Favorite::class, $user->favorites->first());
        $this->assertInstanceOf(Review::class, $user->reviewLikes->first());
        $this->assertInstanceOf(ReadingPlan::class, $user->readingPlans->first());
    }

    public function test_パスワードが自動的にハッシュ化されること(): void
    {
        $user = User::factory()->create([
            'password' => 'secret123',
        ]);

        $this->assertNotSame('secret123', $user->password);
        $this->assertTrue(Hash::check('secret123', $user->password));
    }
}
