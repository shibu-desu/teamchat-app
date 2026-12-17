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
                @if ($channel->is_private)
                    <a class="btn btn--sm" href="{{ route('members.index', $channel) }}">メンバー管理</a>
                @endif
                <a class="btn btn--sm" href="{{ route('channels.edit', $channel) }}">編集</a>
            @endif
        </div>
    </div>
    <div class="channel__body">
        <div class="msg-list">
            @php $prevDate = null; @endphp
            @foreach ($messages as $message)
                @php
                    $date = $message->created_at->format('Y年n月j日');
                    $dayNames = ['日','月','火','水','木','金','土'];
                    $dayName = $dayNames[$message->created_at->dayOfWeek];
                    $dateLabel = $date . '（' . $dayName . '）';
                @endphp
                @if ($date !== $prevDate)
                    <div class="day-sep"><span>{{ $dateLabel }}</span></div>
                    @php $prevDate = $date; @endphp
                @endif

                <article class="msg {{ $message->isDeleted() ? 'msg--deleted' : '' }}">
                    <span class="avatar">{{ mb_substr($message->user->name, 0, 2) }}</span>
                    <div>
                        <div class="msg__head">
                            <span class="msg__name">{{ $message->user->name }}</span>
                            <span class="msg__time">{{ $message->created_at->format('Y/m/d H:i') }}</span>
                        </div>

                        @if ($message->isDeleted())
                            <div class="msg__deleted-note">このメッセージは削除されました</div>
                        @elseif ($editingId === $message->id)
                            <form method="POST" action="{{ route('messages.update', [$channel, $message]) }}">
                                @csrf
                                @method('PATCH')
                                <div class="form-field {{ $errors->has('body') ? 'has-error' : '' }}">
                                    <textarea
                                        class="composer__ta"
                                        name="body"
                                        maxlength="1000"
                                    >{{ old('body', $message->body) }}</textarea>
                                    @error('body')
                                        <div class="field-error">{{ $message }}</div>
                                    @enderror
                                </div>
                                <div class="composer__foot">
                                    <span class="count">1,000文字まで</span>
                                    <a class="btn btn--sm" href="{{ route('channels.show', $channel) }}">やめる</a>
                                    <button class="btn btn--primary btn--sm" type="submit">保存</button>
                                </div>
                            </form>
                        @else
                            <div class="msg__body">{{ $message->body }}@if ($message->isEdited()) <span class="msg__edited">編集済み</span>@endif</div>
                        @endif

                        @if ($message->replies_count > 0)
                            <a class="thread-link" href="{{ route('threads.show', [$channel, $message]) }}">
                                <svg class="ic" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round">
                                    <path d="M2.5 3.5h11v7h-6l-3 2.5v-2.5h-2z"/>
                                </svg>
                                返信{{ $message->replies_count }}件
                            </a>
                        @endif
                    </div>

                    @if (! $message->isDeleted() && auth()->id() === $message->user_id)
                        <div class="msg__acts">
                            <a class="icon-btn" href="{{ route('channels.show', [$channel, 'edit' => $message->id]) }}" title="編集">
                                <svg class="ic" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round">
                                    <path d="M11 2.6 13.4 5 5.4 13H3v-2.4z"/>
                                </svg>
                            </a>
                            <a class="icon-btn" href="{{ route('messages.delete-confirm', [$channel, $message]) }}" title="削除">
                                <svg class="ic" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round">
                                    <path d="M3 4.5h10M6.5 4.5V3h3v1.5M4.5 4.5l.6 8.5h5.8l.6-8.5"/>
                                </svg>
                            </a>
                        </div>
                    @endif
                </article>
            @endforeach
        </div>

        {{ $messages->links() }}

        <div class="composer">
            <form method="POST" action="{{ route('messages.store', $channel) }}">
                @csrf
                <div class="composer__box">
                    <div class="form-field {{ $errors->has('body') ? 'has-error' : '' }}">
                        <textarea
                            class="composer__ta"
                            name="body"
                            placeholder="#{{ $channel->name }} にメッセージを送る"
                            maxlength="1000"
                        >{{ old('body') }}</textarea>
                        @error('body')
                            <div class="field-error">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="composer__foot">
                        <span class="count">1,000文字まで</span>
                        <button class="btn btn--primary btn--sm" type="submit">送信</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@isset($thread)
@section('thread')
<div class="thread-panel">
    <div class="thread-panel__head">
        <span>スレッド</span>
        <a class="btn btn--sm" href="{{ route('channels.show', $channel) }}">×</a>
    </div>
    <div class="thread-panel__body">
        {{-- 元メッセージ --}}
        <article class="msg {{ $thread->isDeleted() ? 'msg--deleted' : '' }}">
            <span class="avatar">{{ mb_substr($thread->user->name, 0, 2) }}</span>
            <div>
                <div class="msg__head">
                    <span class="msg__name">{{ $thread->user->name }}</span>
                    <span class="msg__time">{{ $thread->created_at->format('Y/m/d H:i') }}</span>
                </div>
                @if ($thread->isDeleted())
                    <div class="msg__deleted-note">このメッセージは削除されました</div>
                @else
                    <div class="msg__body">{{ $thread->body }}@if ($thread->isEdited()) <span class="msg__edited">編集済み</span>@endif</div>
                @endif
            </div>
        </article>

        <div class="thread-panel__sep">返信</div>

        {{-- 返信一覧 --}}
        @foreach ($replies as $reply)
            <article class="msg {{ $reply->isDeleted() ? 'msg--deleted' : '' }}">
                <span class="avatar">{{ mb_substr($reply->user->name, 0, 2) }}</span>
                <div>
                    <div class="msg__head">
                        <span class="msg__name">{{ $reply->user->name }}</span>
                        <span class="msg__time">{{ $reply->created_at->format('Y/m/d H:i') }}</span>
                    </div>

                    @if ($reply->isDeleted())
                        <div class="msg__deleted-note">このメッセージは削除されました</div>
                    @elseif ($editingId === $reply->id)
                        <form method="POST" action="{{ route('messages.update', [$channel, $reply]) }}">
                            @csrf
                            @method('PATCH')
                            <div class="form-field {{ $errors->has('body') ? 'has-error' : '' }}">
                                <textarea class="composer__ta" name="body" maxlength="1000">{{ old('body', $reply->body) }}</textarea>
                                @error('body')
                                    <div class="field-error">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="composer__foot">
                                <span class="count">1,000文字まで</span>
                                <a class="btn btn--sm" href="{{ route('threads.show', [$channel, $thread]) }}">やめる</a>
                                <button class="btn btn--primary btn--sm" type="submit">保存</button>
                            </div>
                        </form>
                    @else
                        <div class="msg__body">{{ $reply->body }}@if ($reply->isEdited()) <span class="msg__edited">編集済み</span>@endif</div>
                    @endif
                </div>

                @if (! $reply->isDeleted() && auth()->id() === $reply->user_id)
                    <div class="msg__acts">
                        <a class="icon-btn" href="{{ route('threads.show', [$channel, $thread, 'edit' => $reply->id]) }}" title="編集">
                            <svg class="ic" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round">
                                <path d="M11 2.6 13.4 5 5.4 13H3v-2.4z"/>
                            </svg>
                        </a>
                        <a class="icon-btn" href="{{ route('messages.delete-confirm', [$channel, $reply]) }}" title="削除">
                            <svg class="ic" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round">
                                <path d="M3 4.5h10M6.5 4.5V3h3v1.5M4.5 4.5l.6 8.5h5.8l.6-8.5"/>
                            </svg>
                        </a>
                    </div>
                @endif
            </article>
        @endforeach

        {{-- 返信入力フォーム --}}
        <div class="composer">
            <form method="POST" action="{{ route('replies.store', [$channel, $thread]) }}">
                @csrf
                <div class="composer__box">
                    <div class="form-field {{ $errors->has('body') ? 'has-error' : '' }}">
                        <textarea class="composer__ta" name="body" placeholder="返信する" maxlength="1000">{{ old('body') }}</textarea>
                        @error('body')
                            <div class="field-error">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="composer__foot">
                        <span class="count">1,000文字まで</span>
                        <button class="btn btn--primary btn--sm" type="submit">返信する</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
@endisset
