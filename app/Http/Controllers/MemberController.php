<?php

namespace App\Http\Controllers;

use App\Models\Channel;
use App\Models\User;
use Illuminate\Http\Request;

class MemberController extends Controller
{
    public function index(Channel $channel)
    {
        if (! $this->canView($channel)) {
            abort(404);
        }

        $this->authorize('manageMembers', $channel);

        $members = $channel->members()->get();
        $nonMembers = User::whereNotIn('id', $members->pluck('id'))->orderBy('name')->get();

        return view('members.index', compact('channel', 'members', 'nonMembers'));
    }

    public function store(Request $request, Channel $channel)
    {
        if (! $this->canView($channel)) {
            abort(404);
        }

        $this->authorize('manageMembers', $channel);

        $request->validate([
            'user_id' => [
                'required',
                'exists:users,id',
                function ($attribute, $value, $fail) use ($channel) {
                    if ($channel->members()->where('user_id', $value)->exists()) {
                        $fail('すでにメンバーです');
                    }
                },
            ],
        ], [
            'user_id.required' => 'ユーザーを選択してください',
            'user_id.exists' => 'ユーザーを選択してください',
        ]);

        $channel->members()->attach($request->user_id);

        return redirect()->route('members.index', $channel);
    }

    public function removeConfirm(Channel $channel, User $user)
    {
        if (! $this->canView($channel)) {
            abort(404);
        }

        $this->authorize('manageMembers', $channel);

        if (! $channel->members()->where('user_id', $user->id)->exists()) {
            abort(404);
        }

        if ($user->id === $channel->owner_id) {
            abort(403);
        }

        return view('members.remove-confirm', compact('channel', 'user'));
    }

    public function destroy(Channel $channel, User $user)
    {
        if (! $this->canView($channel)) {
            abort(404);
        }

        $this->authorize('manageMembers', $channel);

        if (! $channel->members()->where('user_id', $user->id)->exists()) {
            abort(404);
        }

        if ($user->id === $channel->owner_id) {
            abort(403);
        }

        $channel->members()->detach($user->id);

        return redirect()->route('members.index', $channel);
    }

    private function canView(Channel $channel): bool
    {
        return ! $channel->is_private
            || $channel->members()->where('user_id', auth()->id())->exists();
    }
}
