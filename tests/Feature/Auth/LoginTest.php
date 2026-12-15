<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    private function createUser(array $attrs = []): User
    {
        return User::factory()->create(array_merge([
            'email' => 'sato@example.com',
            'password' => bcrypt('password1'),
        ], $attrs));
    }

    // 正常系: 正しい認証情報でログインすると /channels へリダイレクト
    public function test_正しい認証情報でログインするとchannelsへリダイレクト(): void
    {
        $this->createUser();

        $response = $this->post('/login', [
            'email' => 'sato@example.com',
            'password' => 'password1',
        ]);

        $response->assertRedirect('/channels');
        $this->assertAuthenticated();
    }

    // T-07: 誤ったパスワードでエラー（1か所にまとめた形式）
    public function test_誤ったパスワードでエラーになる(): void
    {
        $this->createUser();

        $response = $this->post('/login', [
            'email' => 'sato@example.com',
            'password' => 'wrongpassword',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    // T-07: 存在しないメールアドレスでエラー
    public function test_存在しないメールアドレスでエラーになる(): void
    {
        $response = $this->post('/login', [
            'email' => 'notexist@example.com',
            'password' => 'password1',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    // 認可: ログイン済みユーザーが /login にアクセスすると /channels へリダイレクト
    public function test_ログイン済みユーザーがloginにアクセスするとchannelsへリダイレクト(): void
    {
        $user = $this->createUser();

        $response = $this->actingAs($user)->get('/login');

        $response->assertRedirect('/channels');
    }
}
