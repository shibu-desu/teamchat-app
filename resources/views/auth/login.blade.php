@extends('layouts.auth')

@section('title', 'ログイン')

@section('content')
<h1 class="h-display" style="text-align:center;margin-bottom:var(--sp-6);font-size:var(--fs-title)">ログイン</h1>

<form method="POST" action="/login">
    @csrf

    <div class="field">
        <label class="label">メールアドレス</label>
        <input class="input {{ $errors->has('email') ? 'is-error' : '' }}"
               type="email" name="email" value="{{ old('email') }}" autocomplete="email">
        @if ($errors->has('email'))
            <span class="err">{{ $errors->first('email') }}</span>
        @endif
    </div>

    <div class="field">
        <label class="label">パスワード</label>
        <input class="input {{ $errors->has('password') ? 'is-error' : '' }}"
               type="password" name="password" autocomplete="current-password">
        @if ($errors->has('password'))
            <span class="err">{{ $errors->first('password') }}</span>
        @endif
    </div>

    <button type="submit" class="btn btn--primary btn--lg btn--block">ログイン</button>
</form>

<div class="auth__foot">アカウントをお持ちでない方は <a href="{{ route('register') }}">新規登録</a></div>
@endsection
