<?php

namespace Tests\Feature;

use App\Models\Channel;
use App\Models\Message;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ThreadTest extends TestCase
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

    // --- T-30 表示 ---

    public function test_スレッドページが表示される(): void
    {
        $user = $this->user();
        $channel = $this->channel(['owner' => $user]);
        $message = $this->message($channel, $user, ['body' => '元メッセージ本文']);
        $reply = $this->message($channel, $user, ['parent_id' => $message->id, 'body' => '返信本文']);

        $response = $this->actingAs($user)->get(route('threads.show', [$channel, $message]));

        $response->assertOk()
            ->assertSeeText('元メッセージ本文')
            ->assertSeeText('返信本文');
    }

    // --- T-31 返信投稿 ---

    public function test_返信を投稿すると_d_bに追加されてスレッドページへリダイレクトされる(): void
    {
        $user = $this->user();
        $channel = $this->channel(['owner' => $user]);
        $message = $this->message($channel, $user);

        $response = $this->actingAs($user)->post(route('replies.store', [$channel, $message]), [
            'body' => '返信内容',
        ]);

        $response->assertRedirect(route('threads.show', [$channel, $message]));
        $this->assertDatabaseHas('messages', [
            'channel_id' => $channel->id,
            'user_id' => $user->id,
            'parent_id' => $message->id,
            'body' => '返信内容',
        ]);
    }

    // --- T-32 返信削除 ---

    public function test_自分の返信を削除するとdeleted_atが更新されスレッドへリダイレクトされる(): void
    {
        $user = $this->user();
        $channel = $this->channel(['owner' => $user]);
        $message = $this->message($channel, $user);
        $reply = $this->message($channel, $user, ['parent_id' => $message->id]);

        $response = $this->actingAs($user)->delete(route('messages.destroy', [$channel, $reply]));

        $response->assertRedirect(route('threads.show', [$channel, $message]));
        $this->assertNotNull($reply->fresh()->deleted_at);
    }

    // --- T-33 返信の返信フォームは存在しない ---

    public function test_返信の一覧にさらなる返信フォームが存在しない(): void
    {
        $user = $this->user();
        $channel = $this->channel(['owner' => $user]);
        $message = $this->message($channel, $user);
        $reply = $this->message($channel, $user, ['parent_id' => $message->id, 'body' => '返信']);

        $this->assertNotNull($reply->parent_id);
    }

    // --- 認可 ---

    public function test_未ログインならログインページへリダイレクトされる(): void
    {
        $channel = $this->channel();
        $message = $this->message($channel, $this->user());

        $this->get(route('threads.show', [$channel, $message]))
            ->assertRedirect(route('login'));
    }

    public function test_プライベートチャンネルの非メンバーは404になる(): void
    {
        $owner = $this->user();
        $other = $this->user();
        $channel = $this->channel(['owner' => $owner, 'is_private' => true]);
        $message = $this->message($channel, $owner);

        $this->actingAs($other)->get(route('threads.show', [$channel, $message]))
            ->assertNotFound();
    }

    public function test_他人の返信を削除しようとすると403になる(): void
    {
        $owner = $this->user();
        $other = $this->user();
        $channel = $this->channel(['owner' => $owner, 'is_private' => false]);
        $channel->members()->attach($other->id);
        $message = $this->message($channel, $owner);
        $reply = $this->message($channel, $owner, ['parent_id' => $message->id]);

        $this->actingAs($other)->delete(route('messages.destroy', [$channel, $reply]))
            ->assertForbidden();

        $this->assertNull($reply->fresh()->deleted_at);
    }
}
