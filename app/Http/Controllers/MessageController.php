<?php

namespace App\Http\Controllers;

use App\Models\Channel;
use App\Models\Message;
use Illuminate\Http\Request;

class MessageController extends Controller
{
    public function store(Request $request, Channel $channel)
    {
        if (! $this->canView($channel)) {
            abort(404);
        }

        $data = $request->validate([
            'body' => ['required', 'string', 'max:1000'],
        ], [
            'body.required' => 'メッセージを入力してください',
            'body.max' => 'メッセージは1,000文字以内で入力してください',
        ]);

        $channel->messages()->create([
            'user_id' => $request->user()->id,
            'body' => $data['body'],
        ]);

        return redirect()->route('channels.show', $channel);
    }

    public function update(Request $request, Channel $channel, Message $message)
    {
        if (! $this->canView($channel) || $message->channel_id !== $channel->id) {
            abort(404);
        }

        $this->authorize('update', $message);

        $data = $request->validate([
            'body' => ['required', 'string', 'max:1000'],
        ], [
            'body.required' => 'メッセージを入力してください',
            'body.max' => 'メッセージは1,000文字以内で入力してください',
        ]);

        $message->update([
            'body' => $data['body'],
            'edited_at' => now(),
        ]);

        if ($message->parent_id) {
            return redirect()->route('threads.show', [$channel, $message->parent_id]);
        }

        return redirect()->route('channels.show', $channel);
    }

    public function deleteConfirm(Channel $channel, Message $message)
    {
        if (! $this->canView($channel) || $message->channel_id !== $channel->id) {
            abort(404);
        }

        $this->authorize('delete', $message);

        return view('messages.delete-confirm', compact('channel', 'message'));
    }

    public function destroy(Channel $channel, Message $message)
    {
        if (! $this->canView($channel) || $message->channel_id !== $channel->id) {
            abort(404);
        }

        $this->authorize('delete', $message);

        $parentId = $message->parent_id;
        $message->update(['deleted_at' => now()]);

        if ($parentId) {
            return redirect()->route('threads.show', [$channel, $parentId]);
        }

        return redirect()->route('channels.show', $channel);
    }

    private function canView(Channel $channel): bool
    {
        return ! $channel->is_private
            || $channel->members()->where('user_id', auth()->id())->exists();
    }
}
