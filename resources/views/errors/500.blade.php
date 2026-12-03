@extends('layouts.app')
@section('title', 'Server error')
@section('content')
<div class="errorpage card">
    <div class="code">500</div>
    <h1 style="margin-top:12px">Server error</h1>
    <p class="lede" style="margin:8px auto 24px">Something went wrong on our side. The error has been logged.</p>
    <a class="btn" href="{{ url('/') }}">Back to overview</a>
</div>
@endsection
