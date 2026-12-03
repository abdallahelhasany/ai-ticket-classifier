@extends('layouts.app')
@section('title', 'Overview')
@section('content')
<div class="page-head">
    <div>
        <h1>Overview</h1>
        <p class="lede">Every incoming ticket gets a category, a priority and an owning team, each with a confidence score. Low confidence goes to a person.</p>
    </div>
    @can('create', App\Models\Ticket::class)
        <a class="btn" href="{{ route('tickets.create') }}">Classify a ticket</a>
    @endcan
</div>

<div class="grid grid-4">
    <div class="card stat"><div class="num">{{ $counts['total'] }}</div><div class="label">Tickets</div></div>
    <div class="card stat"><div class="num">{{ $counts['needs_review'] }}</div><div class="label">Waiting for review</div></div>
    <div class="card stat"><div class="num">{{ $counts['routed'] }}</div><div class="label">Routed with confidence</div></div>
    <div class="card stat"><div class="num">{{ $counts['reviewed'] }}</div><div class="label">Reviewed by an agent</div></div>
</div>

<div class="grid grid-2" style="margin-top:16px">
    <div class="card">
        <div class="card-head"><h2>Review queue</h2><a class="small" href="{{ route('tickets.index', ['status' => 'needs_review']) }}">All waiting</a></div>
        @forelse ($queue as $ticket)
            <div style="padding:10px 0;border-top:1px solid var(--line)">
                <a href="{{ route('tickets.show', $ticket) }}"><strong>{{ $ticket->subject }}</strong></a>
                <div class="small muted">Best guess: {{ $categories[$ticket->category] ?? $ticket->category }} at {{ round($ticket->category_confidence * 100) }}%</div>
            </div>
        @empty
            <div class="empty">Nothing is waiting for review.</div>
        @endforelse
    </div>
    <div class="card">
        <div class="card-head"><h2>Tickets by category</h2></div>
        @php $max = max(1, $perCategory->max() ?? 1); @endphp
        @foreach ($categories as $slug => $name)
            <div style="display:grid;grid-template-columns:130px 1fr 32px;gap:12px;align-items:center;margin-bottom:10px">
                <span class="small">{{ $name }}</span>
                <div class="meter"><span style="width: {{ round(($perCategory[$slug] ?? 0) / $max * 100) }}%"></span></div>
                <span class="small tnum muted" style="text-align:right">{{ $perCategory[$slug] ?? 0 }}</span>
            </div>
        @endforeach
    </div>
</div>

<div class="card" style="margin-top:16px">
    <div class="card-head"><h2>Latest tickets</h2><span class="small muted">Classifier in use: {{ $driver }}</span></div>
    @include('tickets.table', ['tickets' => $recent, 'categories' => $categories])
</div>
@endsection
