<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_新規会員登録が正常にできること(): void
    {
        $response = $this->post('/register', [
            'name' => '新規ユーザー',
            'email' => 'newuser@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', [
            'name' => '新規ユーザー',
            'email' => 'newuser@example.com',
        ]);
        $response->assertRedirect('/books');
    }

    public function test_会員登録時にバリデーションエラーが発生すること(): void
    {
        User::factory()->create(['email' => 'duplicate@example.com']);

        // 1. 必須項目が空の場合
        $responseEmpty = $this->post('/register', [
            'name' => '',
            'email' => '',
            'password' => '',
            'password_confirmation' => '',
        ]);
        $responseEmpty->assertSessionHasErrors(['name', 'email', 'password']);
        $this->assertGuest();

        // 2. メールアドレス重複・パスワード確認不一致の場合
        $responseInvalid = $this->post('/register', [
            'name' => 'テストユーザー',
            'email' => 'duplicate@example.com',
            'password' => 'password123',
            'password_confirmation' => 'different_password',
        ]);
        $responseInvalid->assertSessionHasErrors(['email', 'password']);
        $this->assertGuest();
    }

    public function test_正しい認証情報でログインできること(): void
    {
        $user = User::factory()->create([
            'email' => 'login@example.com',
            'password' => 'password123',
        ]);

        $response = $this->post('/login', [
            'email' => 'login@example.com',
            'password' => 'password123',
        ]);

        $this->assertAuthenticatedAs($user);
        $response->assertRedirect('/books');
    }

    public function test_誤ったパスワードではログインできないこと(): void
    {
        $user = User::factory()->create([
            'email' => 'login@example.com',
            'password' => 'password123',
        ]);

        $response = $this->post('/login', [
            'email' => 'login@example.com',
            'password' => 'wrong-password',
        ]);

        $response->assertSessionHasErrors(['email']);
        $this->assertGuest();
    }

    public function test_ログイン済みユーザーがログアウトできること(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/logout');

        $this->assertGuest();
        $response->assertRedirect('/');
    }
}
