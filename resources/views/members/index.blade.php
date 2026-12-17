@extends('layouts.app')

@section('title', '#' . $channel->name . ' メンバー管理')

@section('content')
<div class="page">
    <div class="page__head">
        <div>
            <h1 class="h-title">メンバー管理</h1>
            <p class="t-caption" style="margin-top:4px">
                <a href="{{ route('channels.show', $channel) }}">#{{ $channel->name }}</a>
            </p>
        </div>
    </div>

    <div class="rows">
        @foreach ($members as $member)
            <div class="row">
                <div class="row__main">
                    <div class="row__title">{{ $member->name }}</div>
                    <div class="row__sub">{{ $member->email }}</div>
                </div>
                <div class="row__acts">
                    @if ($member->id === $channel->owner_id)
                        <span class="badge badge--private">作成者</span>
                    @else
                        <a class="btn btn--sm btn--danger" href="{{ route('members.remove-confirm', [$channel, $member]) }}">外す</a>
                    @endif
                </div>
            </div>
        @endforeach
    </div>

    <div style="margin-top: 24px;">
        <h2 class="h-title" style="font-size: 1rem;">メンバーを追加</h2>
        <form method="POST" action="{{ route('members.store', $channel) }}" style="margin-top: 12px;">
            @csrf
            <div class="form-field {{ $errors->has('user_id') ? 'has-error' : '' }}">
                <select name="user_id" class="input">
                    <option value="">ユーザーを選択</option>
                    @foreach ($nonMembers as $nonMember)
                        <option value="{{ $nonMember->id }}" {{ old('user_id') == $nonMember->id ? 'selected' : '' }}>
                            {{ $nonMember->name }}
                        </option>
                    @endforeach
                </select>
                @error('user_id')
                    <div class="field-error">{{ $message }}</div>
                @enderror
            </div>
            <div style="margin-top: 8px;">
                <button class="btn btn--primary" type="submit">追加</button>
            </div>
        </form>
    </div>
</div>
@endsection
