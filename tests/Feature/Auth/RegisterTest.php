<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegisterTest extends TestCase
{
    use RefreshDatabase;

    private function validData(array $overrides = []): array
    {
        return array_merge([
            'name' => '佐藤 太郎',
            'email' => 'sato@example.com',
            'password' => 'password1',
            'password_confirmation' => 'password1',
        ], $overrides);
    }

    // T-01: 正常登録すると /channels へリダイレクト
    public function test_正常な入力で登録するとchannelsへリダイレクトされる(): void
    {
        $response = $this->post('/register', $this->validData());

        $response->assertRedirect('/channels');
        $this->assertDatabaseHas('users', ['email' => 'sato@example.com']);
    }

    // T-02: 登録済みメールアドレスでエラー
    public function test_登録済みメールアドレスでエラーになる(): void
    {
        User::factory()->create(['email' => 'sato@example.com']);

        $response = $this->post('/register', $this->validData());

        $response->assertSessionHasErrors('email');
        $this->assertDatabaseCount('users', 1);
    }

    // T-03: パスワード7文字でエラー
    public function test_パスワード7文字でバリデーションエラー(): void
    {
        $response = $this->post('/register', $this->validData([
            'password' => '1234567',
            'password_confirmation' => '1234567',
        ]));

        $response->assertSessionHasErrors('password');
        $this->assertDatabaseCount('users', 0);
    }

    // T-04: パスワード8文字で登録成功
    public function test_パスワード8文字で登録できる(): void
    {
        $response = $this->post('/register', $this->validData([
            'password' => '12345678',
            'password_confirmation' => '12345678',
        ]));

        $response->assertRedirect('/channels');
    }

    // T-05: 表示名30文字で登録成功
    public function test_表示名30文字で登録できる(): void
    {
        $response = $this->post('/register', $this->validData([
            'name' => str_repeat('あ', 30),
        ]));

        $response->assertRedirect('/channels');
    }

    // T-06: 表示名31文字でエラー
    public function test_表示名31文字でバリデーションエラー(): void
    {
        $response = $this->post('/register', $this->validData([
            'name' => str_repeat('あ', 31),
        ]));

        $response->assertSessionHasErrors('name');
        $this->assertDatabaseCount('users', 0);
    }
}
