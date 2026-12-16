<?php

namespace Tests\Feature;

use App\Models\Channel;
use App\Models\Message;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MessageTest extends TestCase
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

    private function message(Channel $channel, User $user, array $attrs = []): Message
    {
        return Message::factory()->create(array_merge([
            'channel_id' => $channel->id,
            'user_id' => $user->id,
        ], $attrs));
    }

    // --- 表示 T-20 ---

    public function test_メッセージを投稿するとチャンネル一覧に表示される(): void
    {
        $user = $this->user();
        $channel = $this->channel(['owner' => $user]);
        $msg = $this->message($channel, $user, ['body' => 'テスト本文']);

        $response = $this->actingAs($user)->get(route('channels.show', $channel));

        $response->assertOk()->assertSeeText('テスト本文');
    }

    public function test_削除済みメッセージは削除されましたと表示される(): void
    {
        $user = $this->user();
        $channel = $this->channel(['owner' => $user]);
        $msg = $this->message($channel, $user, ['body' => '消した内容', 'deleted_at' => now()]);

        $response = $this->actingAs($user)->get(route('channels.show', $channel));

        $response->assertOk()
            ->assertSeeText('このメッセージは削除されました')
            ->assertDontSeeText('消した内容');
    }

    // --- 投稿 AC-4-1, T-21, T-22, T-23 ---

    public function test_メッセージを投稿すると_d_bに追加されてリダイレクトされる(): void
    {
        $user = $this->user();
        $channel = $this->channel(['owner' => $user]);

        $response = $this->actingAs($user)->post(route('messages.store', $channel), [
            'body' => 'こんにちは',
        ]);

        $response->assertRedirect(route('channels.show', $channel));
        $this->assertDatabaseHas('messages', [
            'channel_id' => $channel->id,
            'user_id' => $user->id,
            'body' => 'こんにちは',
        ]);
    }

    public function test_本文1000文字で投稿できる(): void
    {
        $user = $this->user();
        $channel = $this->channel(['owner' => $user]);
        $body = str_repeat('あ', 1000);

        $response = $this->actingAs($user)->post(route('messages.store', $channel), [
            'body' => $body,
        ]);

        $response->assertRedirect(route('channels.show', $channel));
        $this->assertDatabaseHas('messages', ['body' => $body]);
    }

    public function test_本文1001文字でバリデーションエラーになる(): void
    {
        $user = $this->user();
        $channel = $this->channel(['owner' => $user]);

        $response = $this->actingAs($user)->post(route('messages.store', $channel), [
            'body' => str_repeat('あ', 1001),
        ]);

        $response->assertSessionHasErrors('body');
        $this->assertDatabaseCount('messages', 0);
    }

    public function test_空白のみの本文はバリデーションエラーになる(): void
    {
        $user = $this->user();
        $channel = $this->channel(['owner' => $user]);

        $response = $this->actingAs($user)->post(route('messages.store', $channel), [
            'body' => '   ',
        ]);

        $response->assertSessionHasErrors('body');
        $this->assertDatabaseCount('messages', 0);
    }

    public function test_未ログインでの投稿はloginへリダイレクト(): void
    {
        $channel = $this->channel();

        $this->post(route('messages.store', $channel), ['body' => 'test'])
            ->assertRedirect(route('login'));
    }

    // --- 編集 AC-4-2, T-24 ---

    public function test_メッセージを編集すると本文が更新されedited_atがセットされる(): void
    {
        $user = $this->user();
        $channel = $this->channel(['owner' => $user]);
        $msg = $this->message($channel, $user, ['body' => '元の本文']);

        $response = $this->actingAs($user)->patch(route('messages.update', [$channel, $msg]), [
            'body' => '編集後の本文',
        ]);

        $response->assertRedirect(route('channels.show', $channel));
        $this->assertDatabaseHas('messages', [
            'id' => $msg->id,
            'body' => '編集後の本文',
        ]);
        $this->assertNotNull($msg->fresh()->edited_at);
    }

    public function test_再編集しても編集済みが維持される(): void
    {
        $user = $this->user();
        $channel = $this->channel(['owner' => $user]);
        $msg = $this->message($channel, $user, ['body' => '元の本文', 'edited_at' => now()]);

        $this->actingAs($user)->patch(route('messages.update', [$channel, $msg]), [
            'body' => '再編集後',
        ]);

        $this->assertNotNull($msg->fresh()->edited_at);
    }

    public function test_編集でバリデーションエラーになると_d_bが変わらない(): void
    {
        $user = $this->user();
        $channel = $this->channel(['owner' => $user]);
        $msg = $this->message($channel, $user, ['body' => '元の本文']);

        $this->actingAs($user)->patch(route('messages.update', [$channel, $msg]), [
            'body' => '',
        ]);

        $this->assertDatabaseHas('messages', ['id' => $msg->id, 'body' => '元の本文']);
    }

    // --- 削除 AC-4-3, T-25, T-26 ---

    public function test_メッセージを削除するとdeleted_atがセットされ行は残る(): void
    {
        $user = $this->user();
        $channel = $this->channel(['owner' => $user]);
        $msg = $this->message($channel, $user);

        $response = $this->actingAs($user)->delete(route('messages.destroy', [$channel, $msg]));

        $response->assertRedirect(route('channels.show', $channel));
        $this->assertNotNull($msg->fresh()->deleted_at);
        $this->assertDatabaseHas('messages', ['id' => $msg->id]);
    }

    public function test_削除済みメッセージには返信件数が変わらない_t27(): void
    {
        $user = $this->user();
        $channel = $this->channel(['owner' => $user]);
        $msg = $this->message($channel, $user);
        Message::factory()->create(['channel_id' => $channel->id, 'user_id' => $user->id, 'parent_id' => $msg->id]);
        Message::factory()->create(['channel_id' => $channel->id, 'user_id' => $user->id, 'parent_id' => $msg->id, 'deleted_at' => now()]);

        $msg->update(['deleted_at' => now()]);

        $count = $msg->fresh()->replies()->count();
        $this->assertSame(2, $count);
    }

    // --- 認可 AC-4-4, T-28, T-29 ---

    public function test_他人のメッセージを編集しようとすると403になる(): void
    {
        $owner = $this->user();
        $other = $this->user();
        $channel = $this->channel(['owner' => $owner, 'is_private' => false]);
        $channel->members()->attach($other->id);
        $msg = $this->message($channel, $owner);

        $response = $this->actingAs($other)->patch(route('messages.update', [$channel, $msg]), [
            'body' => '書き換え',
        ]);

        $response->assertForbidden();
    }

    public function test_他人のメッセージを削除しようとすると403になる(): void
    {
        $owner = $this->user();
        $other = $this->user();
        $channel = $this->channel(['owner' => $owner, 'is_private' => false]);
        $channel->members()->attach($other->id);
        $msg = $this->message($channel, $owner);

        $response = $this->actingAs($other)->delete(route('messages.destroy', [$channel, $msg]));

        $response->assertForbidden();
        $this->assertNull($msg->fresh()->deleted_at);
    }

    public function test_プライベートチャンネルにメンバーでないユーザーがメッセージ投稿しようとすると404になる(): void
    {
        $owner = $this->user();
        $other = $this->user();
        $channel = $this->channel(['owner' => $owner, 'is_private' => true]);

        $response = $this->actingAs($other)->post(route('messages.store', $channel), [
            'body' => 'こんにちは',
        ]);

        $response->assertNotFound();
    }

    public function test_削除済みメッセージを再削除しようとすると403になる(): void
    {
        $user = $this->user();
        $channel = $this->channel(['owner' => $user]);
        $msg = $this->message($channel, $user, ['deleted_at' => now()]);

        $response = $this->actingAs($user)->delete(route('messages.destroy', [$channel, $msg]));

        $response->assertForbidden();
    }
}
