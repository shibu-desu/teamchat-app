@extends('layouts.app')

@section('title', 'メッセージの削除')

@section('content')
<div class="channel">
    <div class="channel__head">
        <div class="channel__title">
            <span class="sig">
                @if ($channel->is_private)
                    <svg class="ic" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5">
                        <rect x="3.25" y="7" width="9.5" height="6.5" rx="1.5"/>
                        <path d="M5.5 7V5a2.5 2.5 0 0 1 5 0v2"/>
                    </svg>
                @else
                    #
                @endif
            </span>
            {{ $channel->name }}
        </div>
    </div>
    <div class="channel__body">
        <div class="card card--danger">
            <p>このメッセージを削除しますか？</p>
            <blockquote class="confirm-preview">{{ $message->body }}</blockquote>
            <p class="text-danger">この操作は取り消せません。</p>
            <div class="form-actions">
                <form method="POST" action="{{ route('messages.destroy', [$channel, $message]) }}">
                    @csrf
                    @method('DELETE')
                    <button class="btn btn--danger" type="submit">削除する</button>
                </form>
                @if ($message->parent_id)
                    <a class="btn" href="{{ route('threads.show', [$channel, $message->parent_id]) }}">やめる</a>
                @else
                    <a class="btn" href="{{ route('channels.show', $channel) }}">やめる</a>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
