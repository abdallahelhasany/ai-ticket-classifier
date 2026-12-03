@extends('layouts.app')
@section('title', 'Slow down')
@section('content')
<div class="errorpage card">
    <div class="code">429</div>
    <h1 style="margin-top:12px">Slow down</h1>
    <p class="lede" style="margin:8px auto 24px">Too many attempts. Wait a minute and try again.</p>
    <a class="btn" href="{{ url('/') }}">Back to overview</a>
</div>
@endsection
