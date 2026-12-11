<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Genre;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GenreTest extends TestCase
{
    use RefreshDatabase;

    public function test_ジャンル一覧と詳細画面が正常に表示されること(): void
    {
        $user = User::factory()->create();
        $genre = Genre::factory()->create(['name' => '技術書']);
        $book = Book::factory()->create();
        $genre->books()->attach($book->id);

        // 一覧画面（書籍数も表示されること）
        $this->actingAs($user)
            ->get('/genres')
            ->assertStatus(200)
            ->assertSee('技術書')
            ->assertSee('1冊');

        // 詳細画面（紐づく書籍が表示されること）
        $this->actingAs($user)
            ->get("/genres/{$genre->id}")
            ->assertStatus(200)
            ->assertSee($book->title);
    }

    public function test_ジャンルの登録・更新・削除が正常にできること(): void
    {
        $user = User::factory()->create();

        // 1. 登録
        $this->actingAs($user)
            ->post('/genres', ['name' => '新規ジャンル'])
            ->assertRedirect('/genres');

        $this->assertDatabaseHas('genres', ['name' => '新規ジャンル']);
        $genre = Genre::where('name', '新規ジャンル')->firstOrFail();

        // 2. 更新（自身の名前そのままでも一意性エラーにならず更新できること）
        $this->actingAs($user)
            ->put("/genres/{$genre->id}", ['name' => '更新ジャンル'])
            ->assertRedirect('/genres');

        $this->assertDatabaseHas('genres', ['id' => $genre->id, 'name' => '更新ジャンル']);

        // 3. 削除（書籍が紐づいていない場合）
        $this->actingAs($user)
            ->delete("/genres/{$genre->id}")
            ->assertRedirect('/genres');

        $this->assertDatabaseMissing('genres', ['id' => $genre->id]);
    }

    public function test_ジャンル登録・更新時にバリデーションエラーが発生すること(): void
    {
        $user = User::factory()->create();
        Genre::factory()->create(['name' => '既存ジャンル']);

        // 必須チェック
        $this->actingAs($user)
            ->post('/genres', ['name' => ''])
            ->assertSessionHasErrors(['name']);

        // 一意性チェック
        $this->actingAs($user)
            ->post('/genres', ['name' => '既存ジャンル'])
            ->assertSessionHasErrors(['name']);
    }

    public function test_書籍が紐づいているジャンルは削除できないこと(): void
    {
        $user = User::factory()->create();
        $genre = Genre::factory()->create();
        $book = Book::factory()->create();
        $genre->books()->attach($book->id);

        $response = $this->actingAs($user)->delete("/genres/{$genre->id}");

        $response->assertRedirect('/genres');
        $response->assertSessionHas('error');
        $this->assertDatabaseHas('genres', ['id' => $genre->id]);
    }
}
