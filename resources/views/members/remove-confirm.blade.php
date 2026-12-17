@extends('layouts.app')

@section('title', 'メンバーを外す')

@section('content')
<div class="channel">
    <div class="channel__head">
        <div class="channel__title">
            <span class="sig">
                <svg class="ic" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5">
                    <rect x="3.25" y="7" width="9.5" height="6.5" rx="1.5"/>
                    <path d="M5.5 7V5a2.5 2.5 0 0 1 5 0v2"/>
                </svg>
            </span>
            {{ $channel->name }}
        </div>
    </div>
    <div class="channel__body">
        <div class="card card--danger">
            <p>{{ $user->name }} をこのチャンネルから外してもよいですか？</p>
            <div class="form-actions">
                <form method="POST" action="{{ route('members.destroy', [$channel, $user]) }}">
                    @csrf
                    @method('DELETE')
                    <button class="btn btn--danger" type="submit">外す</button>
                </form>
                <a class="btn" href="{{ route('members.index', $channel) }}">やめる</a>
            </div>
        </div>
    </div>
</div>
@endsection
