@extends('layouts.app')
@section('title', 'Not found')
@section('content')
<div class="errorpage card">
    <div class="code">404</div>
    <h1 style="margin-top:12px">Not found</h1>
    <p class="lede" style="margin:8px auto 24px">We could not find that page.</p>
    <a class="btn" href="{{ url('/') }}">Back to overview</a>
</div>
@endsection
