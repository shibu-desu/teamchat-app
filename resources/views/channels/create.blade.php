@extends('layouts.app')

@section('title', 'チャンネルを作る')

@section('content')
<div class="page" style="max-width:680px">
    <h1 class="h-title" style="margin-bottom:var(--sp-6)">チャンネルを作る</h1>

    <form method="POST" action="{{ route('channels.store') }}">
        @csrf
        <div class="card">
            <div class="card__body">

                <div class="field {{ $errors->has('name') ? 'is-error' : '' }}">
                    <label class="label">チャンネル名<span class="req">*</span></label>
                    <input class="input" type="text" name="name" value="{{ old('name') }}">
                    <div class="field-foot">
                        @if ($errors->has('name'))
                            <span class="err">{{ $errors->first('name') }}</span>
                        @else
                            <span></span>
                        @endif
                        <span class="count">{{ mb_strlen(old('name', '')) }} / 50</span>
                    </div>
                </div>

                <div class="field {{ $errors->has('description') ? 'is-error' : '' }}">
                    <label class="label">説明</label>
                    <textarea class="textarea" name="description">{{ old('description') }}</textarea>
                    <div class="field-foot">
                        @if ($errors->has('description'))
                            <span class="err">{{ $errors->first('description') }}</span>
                        @else
                            <span class="help">何について話す場所かを短く書きます。</span>
                        @endif
                        <span class="count">{{ mb_strlen(old('description', '')) }} / 200</span>
                    </div>
                </div>

                <div class="field">
                    <span class="label">公開範囲</span>
                    <div class="radio-set">
                        <label class="radio {{ old('is_private', '0') === '0' ? 'is-checked' : '' }}">
                            <input type="radio" name="is_private" value="0"
                                   {{ old('is_private', '0') === '0' ? 'checked' : '' }}>
                            <span>
                                <span class="rt">公開</span>
                                <span class="rd" style="display:block">ログインしている社員なら誰でも読み書きできます。</span>
                            </span>
                        </label>
                        <label class="radio {{ old('is_private') === '1' ? 'is-checked' : '' }}">
                            <input type="radio" name="is_private" value="1"
                                   {{ old('is_private') === '1' ? 'checked' : '' }}>
                            <span>
                                <span class="rt">プライベート</span>
                                <span class="rd" style="display:block">追加された人だけが読み書きできます。作成者がメンバーを管理します。</span>
                            </span>
                        </label>
                    </div>
                </div>

                <div class="inline-2" style="justify-content:flex-end;margin-top:var(--sp-6)">
                    <a class="btn" href="{{ route('channels.index') }}">キャンセル</a>
                    <button type="submit" class="btn btn--primary">作成する</button>
                </div>

            </div>
        </div>
    </form>
</div>
@endsection
