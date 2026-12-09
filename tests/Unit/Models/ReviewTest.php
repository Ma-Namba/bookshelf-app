<?php

namespace Tests\Unit\Models;

use App\Models\Book;
use App\Models\Review;
use App\Models\ReviewLike;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_リレーションが正しく取得できること(): void
    {
        $review = Review::factory()->create();
        ReviewLike::create(['user_id' => $review->user_id, 'review_id' => $review->id]);

        $this->assertInstanceOf(User::class, $review->user);
        $this->assertInstanceOf(Book::class, $review->book);
        $this->assertInstanceOf(ReviewLike::class, $review->reviewLikes->first());
    }

    public function test_ratingが整数型にキャストされること(): void
    {
        $review = Review::factory()->create([
            'rating' => 5,
        ]);

        $this->assertIsInt($review->rating);
        $this->assertSame(5, $review->rating);
    }
}
