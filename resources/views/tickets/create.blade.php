@extends('layouts.app')
@section('title', 'New ticket')
@section('content')
<div class="page-head"><div><h1>New ticket</h1><p class="lede">Paste what the customer wrote. The classifier decides category, priority and team, and shows its reasoning.</p></div></div>
<form method="POST" action="{{ route('tickets.store') }}" class="card" style="max-width:720px">
    @csrf
    <div class="field">
        <label for="subject">Subject</label>
        <input class="input" id="subject" name="subject" value="{{ old('subject') }}" maxlength="160" required>
        @error('subject')<span class="error">{{ $message }}</span>@enderror
    </div>
    <div class="field">
        <label for="body">Message</label>
        <textarea class="textarea" id="body" name="body" required>{{ old('body') }}</textarea>
        @error('body')<span class="error">{{ $message }}</span>@enderror
    </div>
    <div class="field">
        <label for="requester">Requester <span class="muted">(optional)</span></label>
        <input class="input" id="requester" name="requester" value="{{ old('requester') }}" maxlength="160" placeholder="name or email">
        @error('requester')<span class="error">{{ $message }}</span>@enderror
    </div>
    <button class="btn" type="submit">Classify</button>
</form>
@endsection
