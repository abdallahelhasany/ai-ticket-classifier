@extends('layouts.app')
@section('title', 'Bulk classification')
@section('content')
<div class="page-head"><div><h1>Bulk classification</h1><p class="lede">Paste one ticket per line, or upload a CSV. A CSV can have subject, body and requester columns. Without a header the first column is the ticket text. Up to {{ $limit }} tickets per run.</p></div></div>

<form method="POST" action="{{ route('bulk.store') }}" enctype="multipart/form-data" class="card" style="max-width:820px">
    @csrf
    <div class="field">
        <label for="pasted">Pasted tickets</label>
        <textarea class="textarea" id="pasted" name="pasted" placeholder="One ticket per line">{{ old('pasted') }}</textarea>
        @error('pasted')<span class="error">{{ $message }}</span>@enderror
    </div>
    <div class="field">
        <label for="file">CSV file</label>
        <input class="input" id="file" type="file" name="file" accept=".csv,.txt">
        @error('file')<span class="error">{{ $message }}</span>@enderror
    </div>
    <button class="btn" type="submit">Classify all</button>
</form>

@if ($result)
    <div class="card" style="margin-top:16px">
        <div class="card-head"><h2>Result</h2>
            <span class="small muted">{{ count($result['tickets']) }} classified, {{ collect($result['tickets'])->where('status', 'needs_review')->count() }} need review, {{ count($result['failed']) + count($result['skipped']) }} not processed</span>
        </div>
        @php $categories = App\Models\Category::query()->pluck('name', 'slug'); @endphp
        @include('tickets.table', ['tickets' => collect($result['tickets']), 'categories' => $categories])
        @foreach ($result['skipped'] as $row)<p class="small error" style="margin-top:8px">Line {{ $row['line'] }} skipped: {{ $row['reason'] }}.</p>@endforeach
        @foreach ($result['failed'] as $row)<p class="small error" style="margin-top:8px">Line {{ $row['line'] }} failed: {{ $row['reason'] }}</p>@endforeach
    </div>
@endif
@endsection
