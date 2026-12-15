@extends('layouts.auth')

@section('title', '新規登録')

@section('content')
<h1 class="h-display" style="text-align:center;margin-bottom:var(--sp-6);font-size:var(--fs-title)">新規登録</h1>

<form method="POST" action="/register">
    @csrf

    <div class="field {{ $errors->has('name') ? 'is-error' : '' }}">
        <label class="label">表示名<span class="req">*</span></label>
        <input class="input" type="text" name="name" value="{{ old('name') }}" autocomplete="name">
        <div class="field-foot">
            <span class="help {{ $errors->has('name') ? 'err' : '' }}">
                {{ $errors->first('name') ?: 'メッセージに表示される名前です。' }}
            </span>
            <span class="count">{{ mb_strlen(old('name', '')) }} / 30</span>
        </div>
    </div>

    <div class="field {{ $errors->has('email') ? 'is-error' : '' }}">
        <label class="label">メールアドレス<span class="req">*</span></label>
        <input class="input" type="email" name="email" value="{{ old('email') }}" autocomplete="email">
        @if ($errors->has('email'))
            <span class="err">{{ $errors->first('email') }}</span>
        @endif
    </div>

    <div class="field {{ $errors->has('password') ? 'is-error' : '' }}">
        <label class="label">パスワード<span class="req">*</span></label>
        <input class="input" type="password" name="password" autocomplete="new-password">
        <span class="{{ $errors->has('password') ? 'err' : 'help' }}">
            {{ $errors->first('password') ?: '8文字以上で入力してください。' }}
        </span>
    </div>

    <div class="field {{ $errors->has('password_confirmation') ? 'is-error' : '' }}">
        <label class="label">パスワード（確認用）<span class="req">*</span></label>
        <input class="input" type="password" name="password_confirmation" autocomplete="new-password">
        @if ($errors->has('password_confirmation'))
            <span class="err">{{ $errors->first('password_confirmation') }}</span>
        @endif
    </div>

    <button type="submit" class="btn btn--primary btn--lg btn--block">登録する</button>
</form>

<div class="auth__foot">すでにアカウントをお持ちの方は <a href="{{ route('login') }}">ログイン</a></div>
@endsection
