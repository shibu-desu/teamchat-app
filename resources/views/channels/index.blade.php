@extends('layouts.app')

@section('title', 'チャンネル一覧')

@section('content')
<div class="page">
    <div class="page__head">
        <div>
            <h1 class="h-title">チャンネル一覧</h1>
            <p class="t-caption" style="margin-top:4px">公開チャンネルは、ログインしている社員なら誰でも読み書きできます。</p>
        </div>
        <a class="btn btn--primary" href="{{ route('channels.create') }}">
            <svg class="ic" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round">
                <path d="M8 3.5v9M3.5 8h9"/>
            </svg>
            チャンネルを作る
        </a>
    </div>

    <div class="rows">
        @foreach ($channels as $ch)
            <div class="row">
                <div class="row__main">
                    <div class="row__title">
                        <span class="sig">
                            @if ($ch->is_private)
                                <svg class="ic" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5">
                                    <rect x="3.25" y="7" width="9.5" height="6.5" rx="1.5"/>
                                    <path d="M5.5 7V5a2.5 2.5 0 0 1 5 0v2"/>
                                </svg>
                            @else
                                #
                            @endif
                        </span>
                        {{ $ch->name }}
                        <span class="badge {{ $ch->is_private ? 'badge--private' : 'badge--public' }}">
                            {{ $ch->is_private ? 'プライベート' : '公開' }}
                        </span>
                    </div>
                    <div class="row__sub">
                        {{ $ch->description }}{{ $ch->description ? '　·　' : '' }}作成者：{{ $ch->owner->name }}
                    </div>
                </div>
                <div class="row__acts">
                    @if (auth()->id() === $ch->owner_id && $ch->is_private)
                        <a class="btn btn--sm" href="{{ route('members.index', $ch) }}">メンバー</a>
                    @endif
                    @if (auth()->id() === $ch->owner_id)
                        <a class="btn btn--sm" href="{{ route('channels.edit', $ch) }}">編集</a>
                    @endif
                    <a class="btn btn--sm" href="{{ route('channels.show', $ch) }}">開く</a>
                </div>
            </div>
        @endforeach
    </div>
</div>
@endsection
