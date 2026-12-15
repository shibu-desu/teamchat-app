<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LogoutTest extends TestCase
{
    use RefreshDatabase;

    // AC-1-3: ログアウト後に /login へリダイレクトされる
    public function test_ログアウト後にloginへリダイレクトされる(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/logout');

        $response->assertRedirect('/login');
        $this->assertGuest();
    }

    // T-08: ログアウト後に /channels へ直接アクセスすると /login へリダイレクト
    public function test_ログアウト後にchannelsへアクセスするとloginへリダイレクト(): void
    {
        $response = $this->get('/channels');

        $response->assertRedirect('/login');
    }

    // 認可: 未ログインで POST /logout を叩くと /login へリダイレクト
    public function test_未ログインでlogoutを叩くとloginへリダイレクト(): void
    {
        $response = $this->post('/logout');

        $response->assertRedirect('/login');
    }
}
