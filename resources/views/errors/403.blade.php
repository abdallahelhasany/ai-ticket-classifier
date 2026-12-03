@extends('layouts.app')
@section('title', 'Forbidden')
@section('content')
<div class="errorpage card">
    <div class="code">403</div>
    <h1 style="margin-top:12px">Forbidden</h1>
    <p class="lede" style="margin:8px auto 24px">You do not have access to this page.</p>
    <a class="btn" href="{{ url('/') }}">Back to overview</a>
</div>
@endsection
