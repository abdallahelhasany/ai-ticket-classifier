@extends('layouts.app')
@section('title', 'Sign in')
@section('content')
<div class="auth">
    <div class="card">
        <h1>Sign in</h1>
        <p class="lede" style="margin-bottom:24px">Use your support account to classify and review tickets.</p>
        <form method="POST" action="{{ route('login') }}">
            @csrf
            <div class="field">
                <label for="email">Email</label>
                <input class="input" id="email" type="email" name="email" value="{{ old('email') }}" required autofocus>
                @error('email')<span class="error">{{ $message }}</span>@enderror
            </div>
            <div class="field">
                <label for="password">Password</label>
                <input class="input" id="password" type="password" name="password" required>
                @error('password')<span class="error">{{ $message }}</span>@enderror
            </div>
            <button class="btn" type="submit">Sign in</button>
        </form>
        <p class="demo-note">
            <strong>Demo accounts</strong><br>
            admin@example.test (admin)<br>
            agent@example.test (agent)<br>
            viewer@example.test (viewer)<br>
            Password: <span class="pw">password</span>
        </p>
    </div>
</div>
@endsection
