<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class GoogleBooksApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_13桁_isb_nで_google_books_ap_iから書籍情報を正常取得できること(): void
    {
        $user = User::factory()->create();

        Http::fake([
            'https://googleapis.com*' => Http::response([
                'totalItems' => 1,
                'items' => [
                    [
                        'volumeInfo' => [
                            'title' => 'テスト driven Laravel',
                            'authors' => ['山田太郎', '鈴木花子'],
                            'description' => 'テスト駆動開発の解説書です。',
                            'publishedDate' => '2026-05-10',
                            'imageLinks' => [
                                'thumbnail' => 'http://google.com',
                            ],
                        ],
                    ],
                ],
            ], 200),
        ]);

        $response = $this->actingAs($user)
            ->getJson('/books/isbn/9784101010014');

        $response->assertStatus(200)
            ->assertExactJson([
                'title' => 'テスト driven Laravel',
                'author' => '山田太郎, 鈴木花子',
                'description' => 'テスト駆動開発の解説書です。',
                'published_date' => '2026-05-10',
                'image_url' => 'https://google.com',
            ]);
    }

    public function test_書籍が見つからない場合は404と指定メッセージを返すこと(): void
    {
        $user = User::factory()->create();

        Http::fake([
            'https://googleapis.com*' => Http::response([
                'totalItems' => 0,
            ], 200),
        ]);

        $this->actingAs($user)
            ->getJson('/books/isbn/9784101010014')
            ->assertStatus(404)
            ->assertExactJson([
                'error' => '書籍が見つかりませんでした。',
            ]);
    }

    public function test_クォータ超過時は429と指定メッセージを返すこと(): void
    {
        $user = User::factory()->create();

        Http::fake([
            'https://googleapis.com*' => Http::response(['error' => 'Rate Limit Exceeded'], 429),
        ]);

        $this->actingAs($user)
            ->getJson('/books/isbn/9784101010014')
            ->assertStatus(429)
            ->assertExactJson([
                'error' => 'Google Books API のクォータを超過しました。',
            ]);
    }

    public function test_ap_i通信エラーやタイムアウト時は500と指定メッセージを返すこと(): void
    {
        $user = User::factory()->create();

        // 1. 外部APIが500を返した場合
        Http::fake([
            'https://googleapis.com*' => Http::response([], 500),
        ]);

        $this->actingAs($user)
            ->getJson('/books/isbn/9784101010014')
            ->assertStatus(500)
            ->assertExactJson([
                'error' => 'API通信エラーが発生しました。',
            ]);

        // 2. 接続タイムアウト例外が発生した場合
        Http::fake([
            'https://googleapis.com*' => fn () => throw new ConnectionException('Connection timed out'),
        ]);

        $this->actingAs($user)
            ->getJson('/books/isbn/9784101010014')
            ->assertStatus(500)
            ->assertExactJson([
                'error' => 'API通信エラーが発生しました。',
            ]);
    }

    public function test_13桁数字以外の_isb_nの場合は外部通信せず422を返すこと(): void
    {
        $user = User::factory()->create();

        Http::fake();

        $this->actingAs($user)
            ->getJson('/books/isbn/12345')
            ->assertStatus(422)
            ->assertExactJson([
                'error' => 'ISBNは13桁で入力してください。',
            ]);

        Http::assertNothingSent();
    }
}
