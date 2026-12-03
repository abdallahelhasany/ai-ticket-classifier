@extends('layouts.app')
@section('title', 'Page expired')
@section('content')
<div class="errorpage card">
    <div class="code">419</div>
    <h1 style="margin-top:12px">Page expired</h1>
    <p class="lede" style="margin:8px auto 24px">Your session expired. Go back, reload the page and try again.</p>
    <a class="btn" href="{{ url('/') }}">Back to overview</a>
</div>
@endsection
