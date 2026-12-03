@extends('layouts.app')
@section('title', 'Unavailable')
@section('content')
<div class="errorpage card">
    <div class="code">503</div>
    <h1 style="margin-top:12px">Unavailable</h1>
    <p class="lede" style="margin:8px auto 24px">The service is briefly unavailable. Try again in a moment.</p>
    <a class="btn" href="{{ url('/') }}">Back to overview</a>
</div>
@endsection
