<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_ログイン済みユーザーが同じ書籍に複数回レビューを投稿できること(): void
    {
        $user = User::factory()->create();
        $book = Book::factory()->create();

        // 1回目の投稿
        $this->actingAs($user)
            ->post("/books/{$book->id}/reviews", [
                'rating' => 5,
                'comment' => '1回目のレビューです。',
            ])
            ->assertRedirect("/books/{$book->id}");

        // 2回目の投稿（同一ユーザー・同一書籍）
        $this->actingAs($user)
            ->post("/books/{$book->id}/reviews", [
                'rating' => 4,
                'comment' => '再読後の2回目のレビューです。',
            ])
            ->assertRedirect("/books/{$book->id}");

        $this->assertDatabaseCount('reviews', 2);
    }

    public function test_レビュー投稿と編集で評価範囲外のバリデーションエラーが発生すること(): void
    {
        $user = User::factory()->create();
        $book = Book::factory()->create();
        $review = Review::factory()->create(['user_id' => $user->id, 'book_id' => $book->id]);

        // 1. 投稿時（評価範囲外・コメント未入力・1001文字以上）
        $this->actingAs($user)
            ->post("/books/{$book->id}/reviews", [
                'rating' => 6,
                'comment' => '',
            ])
            ->assertSessionHasErrors(['rating', 'comment']);

        $this->actingAs($user)
            ->post("/books/{$book->id}/reviews", [
                'rating' => 0,
                'comment' => str_repeat('あ', 1001),
            ])
            ->assertSessionHasErrors(['rating', 'comment']);

        // 2. 編集時（評価範囲外・コメント未入力）
        $this->actingAs($user)
            ->put("/reviews/{$review->id}", [
                'rating' => 6,
                'comment' => '',
            ])
            ->assertSessionHasErrors(['rating', 'comment']);
    }

    public function test_投稿者本人がレビューを更新および削除できること(): void
    {
        $user = User::factory()->create();
        $review = Review::factory()->create([
            'user_id' => $user->id,
            'rating' => 3,
            'comment' => '初期コメント',
        ]);

        // 更新
        $this->actingAs($user)
            ->put("/reviews/{$review->id}", [
                'rating' => 5,
                'comment' => '更新後コメント',
            ])
            ->assertRedirect("/books/{$review->book_id}");

        $this->assertDatabaseHas('reviews', [
            'id' => $review->id,
            'rating' => 5,
            'comment' => '更新後コメント',
        ]);

        // 削除
        $this->actingAs($user)
            ->delete("/reviews/{$review->id}")
            ->assertRedirect("/books/{$review->book_id}");

        $this->assertDatabaseMissing('reviews', ['id' => $review->id]);
    }

    public function test_他のユーザーはレビューの編集画面表示・更新・削除ができず403エラーになること(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $review = Review::factory()->create(['user_id' => $owner->id]);

        $this->actingAs($otherUser)->get("/reviews/{$review->id}/edit")->assertForbidden();
        $this->actingAs($otherUser)->put("/reviews/{$review->id}", [
            'rating' => 1,
            'comment' => '不正な更新テスト', // ← この1行を追加
        ])->assertForbidden();
        $this->actingAs($otherUser)->delete("/reviews/{$review->id}")->assertForbidden();

        $this->assertDatabaseHas('reviews', ['id' => $review->id]);
    }
}
