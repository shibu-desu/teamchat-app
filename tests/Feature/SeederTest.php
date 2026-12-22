<?php

namespace Tests\Feature;

use App\Models\Channel;
use App\Models\Message;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * 初期データ（F-22、spec §5-4）。
 */
class SeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // $seed = true は最初のマイグレーション時にしか効かないため、テストごとに明示的に流す
        $this->seed();
    }

    public function test_固定のアカウント3つが入りパスワードでログインできる(): void
    {
        $this->assertDatabaseCount('users', 3);

        foreach ([
            '佐藤 太郎' => 'sato@example.com',
            '鈴木 花子' => 'suzuki@example.com',
            '高橋 健' => 'takahashi@example.com',
        ] as $name => $email) {
            $user = User::where('email', $email)->firstOrFail();
            $this->assertSame($name, $user->name);
            $this->assertTrue(Hash::check('password', $user->password));
        }
    }

    public function test_佐藤でログインすると先頭の全体連絡が開く(): void
    {
        $this->post('/login', ['email' => 'sato@example.com', 'password' => 'password'])
            ->assertRedirect(route('channels.show', Channel::where('name', '全体連絡')->first()));
    }

    public function test_チャンネル4つが決められた種類と作成者で入る(): void
    {
        $this->assertDatabaseCount('channels', 4);

        $expected = [
            '全体連絡' => [false, 'suzuki@example.com'],
            '開発' => [false, 'sato@example.com'],
            '雑談' => [false, 'takahashi@example.com'],
            '採用プロジェクト' => [true, 'sato@example.com'],
        ];

        foreach ($expected as $name => [$isPrivate, $ownerEmail]) {
            $channel = Channel::where('name', $name)->with('owner')->firstOrFail();
            $this->assertSame($isPrivate, $channel->is_private);
            $this->assertSame($ownerEmail, $channel->owner->email);
            // 作成者は公開・プライベートを問わずメンバー（data.md §2 channel_user）
            $this->assertTrue($channel->members()->where('user_id', $channel->owner_id)->exists());
        }
    }

    public function test_採用プロジェクトのメンバーは佐藤と鈴木だけ(): void
    {
        $channel = Channel::where('name', '採用プロジェクト')->firstOrFail();

        $this->assertEqualsCanonicalizing(
            ['sato@example.com', 'suzuki@example.com'],
            $channel->members()->pluck('email')->all()
        );

        $takahashi = User::where('email', 'takahashi@example.com')->firstOrFail();
        $this->actingAs($takahashi)->get(route('channels.show', $channel))->assertNotFound();
    }

    public function test_公開チャンネルにはそれぞれ10件前後のメッセージがあり書いた人と日付がばらける(): void
    {
        foreach (Channel::where('is_private', false)->get() as $channel) {
            $posts = $channel->messages()->whereNull('parent_id')->get();

            $this->assertGreaterThanOrEqual(8, $posts->count(), $channel->name);
            $this->assertLessThanOrEqual(12, $posts->count(), $channel->name);
            $this->assertGreaterThan(1, $posts->pluck('user_id')->unique()->count(), $channel->name);
            $this->assertGreaterThan(1, $posts->map(fn ($m) => $m->created_at->toDateString())->unique()->count(), $channel->name);
        }
    }

    public function test_返信付きのメッセージが2件以上あり1件は返信3件以上(): void
    {
        $replyCounts = Message::whereNull('parent_id')
            ->withCount('replies')
            ->get()
            ->pluck('replies_count')
            ->filter();

        $this->assertGreaterThanOrEqual(2, $replyCounts->count());
        $this->assertGreaterThanOrEqual(3, $replyCounts->max());
    }

    public function test_編集済みのメッセージが1件以上ある(): void
    {
        $this->assertTrue(Message::whereNotNull('edited_at')->whereNull('deleted_at')->exists());

        $channel = Channel::where('name', '開発')->firstOrFail();
        $this->actingAs(User::first())->get(route('channels.show', $channel))->assertSeeText('編集済み');
    }

    public function test_返信は1段までで元メッセージと同じチャンネルにある(): void
    {
        foreach (Message::whereNotNull('parent_id')->with('parent')->get() as $reply) {
            $this->assertNull($reply->parent->parent_id);
            $this->assertSame($reply->parent->channel_id, $reply->channel_id);
        }
    }
}
