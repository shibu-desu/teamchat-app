<?php

namespace App\Http\Controllers;

use App\Models\Channel;
use App\Models\Message;
use Illuminate\Http\Request;

class ThreadController extends Controller
{
    public function show(Channel $channel, Message $message)
    {
        if (! $this->canView($channel)) {
            abort(404);
        }

        if ($message->channel_id !== $channel->id) {
            abort(404);
        }

        if ($message->parent_id !== null) {
            abort(404);
        }

        if ($message->deleted_at !== null) {
            abort(404);
        }

        $messages = $channel->messages()
            ->whereNull('parent_id')
            ->with('user')
            ->withCount('replies')
            ->orderBy('id')
            ->paginate(50);

        $replies = $message->replies()->with('user')->orderBy('id')->get();

        $editingId = (int) request('edit');

        $thread = $message;

        return view('channels.show', compact('channel', 'messages', 'editingId', 'thread', 'replies'));
    }

    public function store(Request $request, Channel $channel, Message $message)
    {
        if (! $this->canView($channel)) {
            abort(404);
        }

        if ($message->channel_id !== $channel->id || $message->parent_id !== null || $message->deleted_at !== null) {
            abort(404);
        }

        $data = $request->validate([
            'body' => ['required', 'string', 'max:1000'],
        ], [
            'body.required' => 'メッセージを入力してください',
            'body.max' => 'メッセージは1,000文字以内で入力してください',
        ]);

        $message->replies()->create([
            'channel_id' => $channel->id,
            'user_id' => auth()->id(),
            'body' => $data['body'],
        ]);

        return redirect()->route('threads.show', [$channel, $message]);
    }

    private function canView(Channel $channel): bool
    {
        return ! $channel->is_private
            || $channel->members()->where('user_id', auth()->id())->exists();
    }
}
