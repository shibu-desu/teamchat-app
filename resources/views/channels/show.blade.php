@extends('layouts.app')

@section('title', '#' . $channel->name)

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
        <div class="channel__acts">
            @if (auth()->id() === $channel->owner_id)
                <a class="btn btn--sm" href="{{ route('channels.edit', $channel) }}">編集</a>
            @endif
        </div>
    </div>
    <div class="channel__body">
        {{-- メッセージ一覧は後の Issue で実装する --}}
    </div>
</div>
@endsection
