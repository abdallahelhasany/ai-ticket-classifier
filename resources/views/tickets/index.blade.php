@extends('layouts.app')
@section('title', 'Tickets')
@section('content')
<div class="page-head">
    <div><h1>Tickets</h1><p class="lede">Filter by status or category. Open a ticket to see why it was classified that way.</p></div>
    @can('create', App\Models\Ticket::class)<a class="btn" href="{{ route('tickets.create') }}">New ticket</a>@endcan
</div>

<form method="GET" class="card" style="margin-bottom:16px;padding:18px 24px">
    <div class="row" style="align-items:flex-end">
        <div class="field" style="margin:0">
            <label for="status">Status</label>
            <select class="select" id="status" name="status">
                <option value="">All</option>
                @foreach (['needs_review' => 'Needs review', 'routed' => 'Routed', 'reviewed' => 'Reviewed'] as $value => $label)
                    <option value="{{ $value }}" @selected(($filters['status'] ?? null) === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="field" style="margin:0">
            <label for="category">Category</label>
            <select class="select" id="category" name="category">
                <option value="">All</option>
                @foreach ($categories as $slug => $name)
                    <option value="{{ $slug }}" @selected(($filters['category'] ?? null) === $slug)>{{ $name }}</option>
                @endforeach
            </select>
        </div>
        <div class="filter-submit"><button class="btn btn-secondary" type="submit">Filter</button></div>
    </div>
</form>

@include('tickets.table', ['tickets' => $tickets, 'categories' => $categories])
<div class="pager">{{ $tickets->links('partials.pager') }}</div>
@endsection
