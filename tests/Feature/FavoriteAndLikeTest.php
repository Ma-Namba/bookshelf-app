<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FavoriteAndLikeTest extends TestCase
{
    use RefreshDatabase;

    public function test_お気に入りの登録・解除トグルとお気に入り一覧表示ができること(): void
    {
        $user = User::factory()->create();
        $book = Book::factory()->create();

        // 1回目：登録
        $this->actingAs($user)->post("/books/{$book->id}/favorites")->assertRedirect();
        $this->assertDatabaseHas('favorites', ['user_id' => $user->id, 'book_id' => $book->id]);

        // お気に入り一覧に表示されること
        $this->actingAs($user)->get('/favorites')->assertStatus(200)->assertSee($book->title);

        // 2回目：解除
        $this->actingAs($user)->post("/books/{$book->id}/favorites")->assertRedirect();
        $this->assertDatabaseMissing('favorites', ['user_id' => $user->id, 'book_id' => $book->id]);
    }

    public function test_レビューへのいいね登録・解除トグルができること(): void
    {
        $user = User::factory()->create();
        $review = Review::factory()->create();

        // 1回目：いいね登録
        $this->actingAs($user)->post("/reviews/{$review->id}/like")->assertRedirect();
        $this->assertDatabaseHas('review_likes', ['user_id' => $user->id, 'review_id' => $review->id]);

        // 2回目：いいね解除
        $this->actingAs($user)->post("/reviews/{$review->id}/like")->assertRedirect();
        $this->assertDatabaseMissing('review_likes', ['user_id' => $user->id, 'review_id' => $review->id]);
    }
}
