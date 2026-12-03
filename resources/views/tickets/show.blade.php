@extends('layouts.app')
@section('title', 'Ticket #'.$ticket->id)
@section('content')
<div class="page-head">
    <div>
        <h1>{{ $ticket->subject }}</h1>
        <p class="lede">Ticket #{{ $ticket->id }} &middot; {{ $ticket->created_at->format('j M Y, H:i') }} @if($ticket->requester) &middot; {{ $ticket->requester }} @endif</p>
    </div>
    <div>@include('partials.status', ['status' => $ticket->status])</div>
</div>

@if ($ticket->needsReview())
    <div class="flash" style="border-left-color:var(--warn)">
        <strong>Not routed.</strong> A person has to confirm this ticket before it goes to a team.
        <ul class="small muted" style="margin-top:6px;padding-left:18px;list-style:disc">
            @foreach ($ticket->explanation['review_reasons'] ?? [] as $reason)<li>{{ $reason }}</li>@endforeach
        </ul>
    </div>
@endif

<div class="card"><div class="quote">{{ $ticket->body }}</div></div>

<div class="card">
    <div class="card-head"><h2>Why it was classified this way</h2><span class="small muted">Classifier: {{ $ticket->classifier }}</span></div>
    @include('partials.explanation')
</div>

<div class="card">
    <div class="card-head"><h2>Review</h2>
        @if ($ticket->isReviewed())<span class="small muted">Reviewed by {{ $ticket->reviewer?->name ?? 'a former agent' }}, {{ $ticket->reviewed_at->format('j M Y, H:i') }}</span>@endif
    </div>
    @can('review', $ticket)
        <p class="lede" style="margin-bottom:20px">Confirm the prediction or change any field. Each change becomes training signal: the words in this ticket gain weight for the label you choose.</p>
        <form method="POST" action="{{ route('tickets.review', $ticket) }}">
            @csrf @method('PATCH')
            <div class="row">
                <div class="field">
                    <label for="category">Category</label>
                    <select class="select" id="category" name="category">
                        @foreach ($categories as $slug => $name)<option value="{{ $slug }}" @selected(old('category', $ticket->category) === $slug)>{{ $name }}</option>@endforeach
                    </select>
                    @error('category')<span class="error">{{ $message }}</span>@enderror
                </div>
                <div class="field">
                    <label for="priority">Priority</label>
                    <select class="select" id="priority" name="priority">
                        @foreach ($priorities as $p)<option value="{{ $p }}" @selected(old('priority', $ticket->priority) === $p)>{{ ucfirst($p) }}</option>@endforeach
                    </select>
                    @error('priority')<span class="error">{{ $message }}</span>@enderror
                </div>
                <div class="field">
                    <label for="team">Team</label>
                    <select class="select" id="team" name="team">
                        @foreach ($teams as $slug => $name)<option value="{{ $slug }}" @selected(old('team', $ticket->team) === $slug)>{{ $name }}</option>@endforeach
                    </select>
                    @error('team')<span class="error">{{ $message }}</span>@enderror
                </div>
            </div>
            <button class="btn" type="submit">Save decision</button>
        </form>
    @else
        <p class="muted">Your role can read tickets but not change them.</p>
    @endcan

    @if ($ticket->corrections->isNotEmpty())
        <h3 style="margin-top:24px;margin-bottom:8px">Corrections recorded on this ticket</h3>
        @foreach ($ticket->corrections as $c)
            <p class="small">{{ ucfirst($c->dimension) }}: <span class="muted">{{ $c->from_label }}</span> changed to <strong>{{ $c->to_label }}</strong>, {{ count($c->terms) }} terms learned at weight {{ $c->weight }}.</p>
        @endforeach
    @endif
</div>
@endsection
