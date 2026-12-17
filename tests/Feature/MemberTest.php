<?php

namespace Tests\Feature;

use App\Models\Channel;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MemberTest extends TestCase
{
    use RefreshDatabase;

    private function user(): User
    {
        return User::factory()->create();
    }

    private function channel(array $attrs = []): Channel
    {
        $owner = $attrs['owner'] ?? $this->user();
        unset($attrs['owner']);

        $channel = Channel::factory()->create(array_merge([
            'owner_id' => $owner->id,
        ], $attrs));

        $channel->members()->attach($owner->id);

        return $channel;
    }

    // --- T-16: メンバー追加 ---

    public function test_プライベートチャンネルにメンバーを追加するとそのユーザーがアクセスできる(): void
    {
        $owner = $this->user();
        $other = $this->user();
        $channel = $this->channel(['owner' => $owner, 'is_private' => true]);

        $this->actingAs($owner)->post(route('members.store', $channel), [
            'user_id' => $other->id,
        ])->assertRedirect(route('members.index', $channel));

        $this->assertDatabaseHas('channel_user', [
            'channel_id' => $channel->id,
            'user_id' => $other->id,
        ]);

        $this->actingAs($other)->get(route('channels.show', $channel))->assertOk();
    }

    // --- T-17: メンバー削除 ---

    public function test_メンバーを外すとそのユーザーが当該チャンネルへアクセスすると404になる(): void
    {
        $owner = $this->user();
        $other = $this->user();
        $channel = $this->channel(['owner' => $owner, 'is_private' => true]);
        $channel->members()->attach($other->id);

        $this->actingAs($owner)->delete(route('members.destroy', [$channel, $other]))
            ->assertRedirect(route('members.index', $channel));

        $this->assertDatabaseMissing('channel_user', [
            'channel_id' => $channel->id,
            'user_id' => $other->id,
        ]);

        $this->actingAs($other)->get(route('channels.show', $channel))->assertNotFound();
    }

    // --- T-18: 作成者には「外す」リンクが表示されない ---

    public function test_作成者自身はメンバー管理画面に外すリンクが表示されない(): void
    {
        $owner = $this->user();
        $channel = $this->channel(['owner' => $owner, 'is_private' => true]);

        $response = $this->actingAs($owner)->get(route('members.index', $channel));

        $response->assertOk();
        $response->assertSeeText($owner->name);
        $response->assertSeeText('作成者');
        $response->assertDontSeeText('外す');
    }

    // --- T-19: 公開チャンネルにはメンバー管理リンクが表示されない ---

    public function test_公開チャンネルのshowページにはメンバー管理へのリンクが表示されない(): void
    {
        $owner = $this->user();
        $public = $this->channel(['owner' => $owner, 'is_private' => false]);

        $response = $this->actingAs($owner)->get(route('channels.show', $public));

        $response->assertOk();
        $response->assertDontSeeText('メンバー管理');
    }

    public function test_プライベートチャンネルのshowページにはメンバー管理へのリンクが表示される(): void
    {
        $owner = $this->user();
        $private = $this->channel(['owner' => $owner, 'is_private' => true]);

        $response = $this->actingAs($owner)->get(route('channels.show', $private));

        $response->assertOk();
        $response->assertSeeText('メンバー管理');
    }

    // --- 認可 ---

    public function test_非オーナーがmembers_indexを開くと403(): void
    {
        $owner = $this->user();
        $other = $this->user();
        $channel = $this->channel(['owner' => $owner, 'is_private' => true]);
        $channel->members()->attach($other->id);

        $this->actingAs($other)->get(route('members.index', $channel))->assertForbidden();
    }

    public function test_公開チャンネルのオーナーがmembers_indexを開くと403(): void
    {
        $owner = $this->user();
        $channel = $this->channel(['owner' => $owner, 'is_private' => false]);

        $this->actingAs($owner)->get(route('members.index', $channel))->assertForbidden();
    }

    // --- 未ログイン ---

    public function test_未ログインでmembers_indexにアクセスすると302ログイン画面へリダイレクト(): void
    {
        $owner = $this->user();
        $channel = $this->channel(['owner' => $owner, 'is_private' => true]);

        $this->get(route('members.index', $channel))->assertRedirect(route('login'));
    }

    // --- バリデーション ---

    public function test_すでにメンバーのユーザーを追加しようとするとバリデーションエラー(): void
    {
        $owner = $this->user();
        $other = $this->user();
        $channel = $this->channel(['owner' => $owner, 'is_private' => true]);
        $channel->members()->attach($other->id);

        $this->actingAs($owner)->post(route('members.store', $channel), [
            'user_id' => $other->id,
        ])->assertSessionHasErrors('user_id');
    }

    public function test_user_idが空のときバリデーションエラー(): void
    {
        $owner = $this->user();
        $channel = $this->channel(['owner' => $owner, 'is_private' => true]);

        $this->actingAs($owner)->post(route('members.store', $channel), [
            'user_id' => '',
        ])->assertSessionHasErrors('user_id');
    }

    // --- removeConfirm: 作成者を外そうとすると 403 ---

    public function test_作成者をremove_confirmしようとすると403(): void
    {
        $owner = $this->user();
        $channel = $this->channel(['owner' => $owner, 'is_private' => true]);

        $this->actingAs($owner)->get(route('members.remove-confirm', [$channel, $owner]))->assertForbidden();
    }

    // --- destroy: メンバーでないユーザーを外そうとすると 404 ---

    public function test_メンバーでないユーザーをdestroyしようとすると404(): void
    {
        $owner = $this->user();
        $other = $this->user();
        $channel = $this->channel(['owner' => $owner, 'is_private' => true]);

        $this->actingAs($owner)->delete(route('members.destroy', [$channel, $other]))->assertNotFound();
    }
}
