<?php

namespace App\Http\Controllers;

use App\Models\Channel;
use Illuminate\Http\Request;

class ChannelController extends Controller
{
    public function index()
    {
        $channels = Channel::visibleTo(auth()->user())
            ->with('owner')
            ->orderBy('id')
            ->get();

        return view('channels.index', compact('channels'));
    }

    public function create()
    {
        return view('channels.create');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:50'],
            'description' => ['nullable', 'string', 'max:200'],
            'is_private' => ['required', 'boolean'],
        ], [
            'name.required' => 'チャンネル名を入力してください',
            'name.max' => 'チャンネル名は50文字以内で入力してください',
            'description.max' => '説明は200文字以内で入力してください',
        ]);

        if ($this->isDuplicateName($request->name, $request->user())) {
            return back()->withErrors(['name' => '同じ名前のチャンネルがすでにあります'])->withInput();
        }

        $channel = Channel::create([
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'is_private' => $data['is_private'],
            'owner_id' => $request->user()->id,
        ]);

        $channel->members()->attach($request->user()->id);

        return redirect()->route('channels.show', $channel);
    }

    public function show(Channel $channel)
    {
        if (! $this->canView($channel)) {
            abort(404);
        }

        $messages = $channel->messages()
            ->whereNull('parent_id')
            ->with('user')
            ->withCount('replies')
            ->orderBy('id')
            ->paginate(50);

        $editingId = (int) request('edit');

        return view('channels.show', compact('channel', 'messages', 'editingId'));
    }

    public function edit(Channel $channel)
    {
        if (! $this->canView($channel)) {
            abort(404);
        }

        $this->authorize('update', $channel);

        return view('channels.edit', compact('channel'));
    }

    public function update(Request $request, Channel $channel)
    {
        if (! $this->canView($channel)) {
            abort(404);
        }

        $this->authorize('update', $channel);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:50'],
            'description' => ['nullable', 'string', 'max:200'],
        ], [
            'name.required' => 'チャンネル名を入力してください',
            'name.max' => 'チャンネル名は50文字以内で入力してください',
            'description.max' => '説明は200文字以内で入力してください',
        ]);

        if ($this->isDuplicateName($request->name, $request->user(), $channel)) {
            return back()->withErrors(['name' => '同じ名前のチャンネルがすでにあります'])->withInput();
        }

        $channel->update([
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
        ]);

        return redirect()->route('channels.show', $channel);
    }

    public function destroy(Request $request, Channel $channel)
    {
        if (! $this->canView($channel)) {
            abort(404);
        }

        $this->authorize('delete', $channel);

        if ($request->input('confirm_name') !== $channel->name) {
            return back()->withErrors(['confirm_name' => 'チャンネル名が一致しません'])->withInput();
        }

        $channel->delete();

        return redirect()->route('channels.index');
    }

    private function canView(Channel $channel): bool
    {
        return ! $channel->is_private
            || $channel->members()->where('user_id', auth()->id())->exists();
    }

    private function isDuplicateName(string $name, $user, ?Channel $excluding = null): bool
    {
        return Channel::where('name', $name)
            ->where(function ($q) use ($user) {
                $q->where('is_private', false)
                    ->orWhereHas('members', fn ($q) => $q->where('user_id', $user->id));
            })
            ->when($excluding !== null, fn ($q) => $q->where('id', '!=', $excluding->id))
            ->exists();
    }
}
