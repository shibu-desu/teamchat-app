<?php

namespace Tests\Feature;

use App\Models\Channel;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ChannelTest extends TestCase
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

    // --- 表示 ---

    public function test_チャンネル一覧が表示される(): void
    {
        $user = $this->user();
        $public = $this->channel(['owner' => $user, 'is_private' => false]);
        $private = $this->channel(['owner' => $user, 'is_private' => true]);

        $response = $this->actingAs($user)->get(route('channels.index'));

        $response->assertOk()
            ->assertSeeText($public->name)
            ->assertSeeText($private->name);
    }

    public function test_未ログインでchannels_indexにアクセスするとloginへリダイレクト(): void
    {
        $this->get(route('channels.index'))->assertRedirect(route('login'));
    }

    // --- 作成 T-09, T-10, AC-2-1 ---

    public function test_公開チャンネルを作成すると作成者以外もアクセスできる(): void
    {
        $owner = $this->user();
        $other = $this->user();

        $this->actingAs($owner)->post(route('channels.store'), [
            'name' => 'テストチャンネル',
            'description' => '',
            'is_private' => '0',
        ])->assertRedirect();

        $channel = Channel::where('name', 'テストチャンネル')->first();
        $this->assertNotNull($channel);

        $this->actingAs($other)->get(route('channels.show', $channel))->assertOk();
    }

    public function test_プライベートチャンネルを作成すると他ユーザーは404(): void
    {
        $owner = $this->user();
        $other = $this->user();

        $this->actingAs($owner)->post(route('channels.store'), [
            'name' => 'プライベート',
            'description' => '',
            'is_private' => '1',
        ]);

        $channel = Channel::where('name', 'プライベート')->first();

        $this->actingAs($other)->get(route('channels.show', $channel))->assertNotFound();
    }

    public function test_チャンネル作成後は作成者がchannel_userに登録される(): void
    {
        $owner = $this->user();

        $this->actingAs($owner)->post(route('channels.store'), [
            'name' => 'テスト',
            'description' => '',
            'is_private' => '0',
        ]);

        $channel = Channel::where('name', 'テスト')->first();
        $this->assertDatabaseHas('channel_user', [
            'channel_id' => $channel->id,
            'user_id' => $owner->id,
        ]);
    }

    // --- バリデーション T-11, T-12, T-13 ---

    public function test_チャンネル名50文字で作成できる(): void
    {
        $user = $this->user();

        $this->actingAs($user)->post(route('channels.store'), [
            'name' => str_repeat('あ', 50),
            'is_private' => '0',
        ])->assertRedirect();

        $this->assertDatabaseHas('channels', ['name' => str_repeat('あ', 50)]);
    }

    public function test_チャンネル名51文字でバリデーションエラー(): void
    {
        $user = $this->user();

        $this->actingAs($user)->post(route('channels.store'), [
            'name' => str_repeat('あ', 51),
            'is_private' => '0',
        ])->assertSessionHasErrors('name');

        $this->assertDatabaseCount('channels', 0);
    }

    public function test_見える範囲の同名チャンネルはエラー(): void
    {
        $user = $this->user();
        Channel::factory()->create(['name' => '重複', 'is_private' => false, 'owner_id' => $user->id]);

        $this->actingAs($user)->post(route('channels.store'), [
            'name' => '重複',
            'is_private' => '0',
        ])->assertSessionHasErrors('name');

        $this->assertDatabaseCount('channels', 1);
    }

    public function test_見えないプライベートチャンネルと同名は作成できる(): void
    {
        $owner = $this->user();
        $other = $this->user();

        Channel::factory()->create([
            'name' => '隠れチャンネル',
            'is_private' => true,
            'owner_id' => $owner->id,
        ]);

        $this->actingAs($other)->post(route('channels.store'), [
            'name' => '隠れチャンネル',
            'is_private' => '0',
        ])->assertRedirect();

        $this->assertDatabaseCount('channels', 2);
    }

    // --- 編集 AC-2-2 ---

    public function test_チャンネル名と説明を編集できる(): void
    {
        $owner = $this->user();
        $channel = $this->channel(['owner' => $owner]);

        $this->actingAs($owner)->patch(route('channels.update', $channel), [
            'name' => '新しい名前',
            'description' => '新しい説明',
        ])->assertRedirect(route('channels.show', $channel));

        $this->assertDatabaseHas('channels', [
            'id' => $channel->id,
            'name' => '新しい名前',
            'description' => '新しい説明',
        ]);
    }

    // --- 削除 AC-2-3, T-14 ---

    public function test_正しいチャンネル名を入力して削除できる(): void
    {
        $owner = $this->user();
        $channel = $this->channel(['owner' => $owner]);

        $this->actingAs($owner)->delete(route('channels.destroy', $channel), [
            'confirm_name' => $channel->name,
        ])->assertRedirect(route('channels.index'));

        $this->assertDatabaseMissing('channels', ['id' => $channel->id]);
    }

    public function test_間違ったチャンネル名を入力するとエラーでチャンネルは削除されない(): void
    {
        $owner = $this->user();
        $channel = $this->channel(['owner' => $owner]);

        $this->actingAs($owner)->delete(route('channels.destroy', $channel), [
            'confirm_name' => '間違い',
        ])->assertSessionHasErrors('confirm_name');

        $this->assertDatabaseHas('channels', ['id' => $channel->id]);
    }

    // --- 認可 AC-2-4, T-15 ---

    public function test_作成者以外が編集_ur_lを直接開くと403(): void
    {
        $owner = $this->user();
        $other = $this->user();
        $channel = $this->channel(['owner' => $owner, 'is_private' => false]);

        $this->actingAs($other)->get(route('channels.edit', $channel))->assertForbidden();
    }

    public function test_プライベートチャンネルの非メンバーが編集_ur_lを開くと404(): void
    {
        $owner = $this->user();
        $other = $this->user();
        $channel = $this->channel(['owner' => $owner, 'is_private' => true]);

        $this->actingAs($other)->get(route('channels.edit', $channel))->assertNotFound();
    }

    public function test_未ログインでchannels_showにアクセスするとloginへリダイレクト(): void
    {
        $channel = $this->channel(['is_private' => false]);

        $this->get(route('channels.show', $channel))->assertRedirect(route('login'));
    }
}
