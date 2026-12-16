@extends('layouts.app')

@section('title', 'チャンネルを編集する')

@section('content')
<div class="page" style="max-width:680px">
    <h1 class="h-title" style="margin-bottom:var(--sp-6)">チャンネルを編集する</h1>

    <form method="POST" action="{{ route('channels.update', $channel) }}">
        @csrf
        @method('PATCH')
        <div class="card" style="margin-bottom:var(--sp-8)">
            <div class="card__body">

                <div class="field {{ $errors->has('name') ? 'is-error' : '' }}">
                    <label class="label">チャンネル名<span class="req">*</span></label>
                    <input class="input" type="text" name="name" value="{{ old('name', $channel->name) }}">
                    <div class="field-foot">
                        @if ($errors->has('name'))
                            <span class="err">{{ $errors->first('name') }}</span>
                        @else
                            <span class="help">{{ $channel->is_private ? 'プライベートチャンネルです。公開範囲はあとから変更できません。' : '公開チャンネルです。公開範囲はあとから変更できません。' }}</span>
                        @endif
                        <span class="count">{{ mb_strlen(old('name', $channel->name)) }} / 50</span>
                    </div>
                </div>

                <div class="field {{ $errors->has('description') ? 'is-error' : '' }}">
                    <label class="label">説明</label>
                    <textarea class="textarea" name="description">{{ old('description', $channel->description) }}</textarea>
                    <div class="field-foot">
                        @if ($errors->has('description'))
                            <span class="err">{{ $errors->first('description') }}</span>
                        @else
                            <span></span>
                        @endif
                        <span class="count">{{ mb_strlen(old('description', $channel->description ?? '')) }} / 200</span>
                    </div>
                </div>

                <div class="inline-2" style="justify-content:flex-end;margin-top:var(--sp-6)">
                    <a class="btn" href="{{ route('channels.show', $channel) }}">キャンセル</a>
                    <button type="submit" class="btn btn--primary">保存する</button>
                </div>

            </div>
        </div>
    </form>

    <h2 class="h-heading" style="margin-bottom:var(--sp-3)">チャンネルを削除する</h2>
    <div class="danger-box">
        @if (request('confirm_delete'))
            <div class="card" style="border-color:var(--danger-line)">
                <div class="card__body">
                    <div class="h-heading" style="margin-bottom:var(--sp-2)">「{{ $channel->name }}」を削除しますか？</div>
                    <p class="t-body t-muted" style="margin-bottom:var(--sp-4)">この操作は取り消せません。確認のためチャンネル名を入力してください。</p>

                    <form method="POST" action="{{ route('channels.destroy', $channel) }}">
                        @csrf
                        @method('DELETE')
                        <input class="input {{ $errors->has('confirm_name') ? 'is-error' : '' }}"
                               type="text" name="confirm_name"
                               placeholder="{{ $channel->name }}"
                               value="{{ old('confirm_name') }}"
                               style="max-width:280px">
                        @if ($errors->has('confirm_name'))
                            <div class="err" style="margin-top:4px">{{ $errors->first('confirm_name') }}</div>
                        @endif
                        <div class="inline-2" style="justify-content:flex-end;margin-top:var(--sp-5)">
                            <a class="btn" href="{{ route('channels.edit', $channel) }}">やめる</a>
                            <button type="submit" class="btn btn--danger-solid">削除する（確定）</button>
                        </div>
                    </form>
                </div>
            </div>
        @else
            <div class="spread" style="margin-bottom:var(--sp-4)">
                <div>
                    <div class="t-label" style="color:var(--danger)">このチャンネルを削除します</div>
                    <div class="t-caption">メッセージと返信もすべて削除され、元に戻せません。</div>
                </div>
                <a class="btn btn--danger" href="{{ route('channels.edit', $channel) }}?confirm_delete=1">削除する</a>
            </div>
        @endif
    </div>
</div>
@endsection
