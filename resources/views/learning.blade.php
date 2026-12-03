@extends('layouts.app')
@section('title', 'Learning')
@section('content')
@php
    $pct = fn ($v) => $v === null ? 'n/a' : round($v * 100).'%';
    $daily = $overview['daily'];
@endphp
<div class="page-head"><div><h1>Learning</h1><p class="lede">A reviewed ticket is correct when nobody had to change any field. Corrections feed straight back into the model, so accuracy should climb as agents fix mistakes.</p></div></div>

<div class="grid grid-4">
    <div class="card stat"><div class="num">{{ $pct($overview['accuracy']) }}</div><div class="label">Overall accuracy ({{ $overview['correct'] }} of {{ $overview['reviewed'] }} reviewed)</div></div>
    @foreach ($overview['fields'] as $field => $f)
        <div class="card stat"><div class="num">{{ $pct($f['accuracy']) }}</div><div class="label">{{ ucfirst($field) }} accuracy</div></div>
    @endforeach
</div>

<div class="card" style="margin-top:16px">
    <div class="card-head"><h2>Accuracy over time</h2><span class="small muted">Bars: each day. Line: cumulative.</span></div>
    @if (count($daily) === 0)
        <div class="empty">No tickets have been reviewed yet.</div>
    @else
        @php
            $w = 960; $h = 220; $padL = 36; $padB = 28; $padT = 10; $plotW = $w - $padL - 8; $plotH = $h - $padB - $padT;
            $n = count($daily); $slot = $plotW / $n; $barW = min(34, $slot * 0.6);
            $y = fn ($v) => $padT + $plotH * (1 - ($v ?? 0));
            $line = [];
        @endphp
        <svg class="chart" viewBox="0 0 {{ $w }} {{ $h }}" role="img" aria-label="Daily and cumulative classification accuracy">
            @foreach ([0, .25, .5, .75, 1] as $g)
                <line x1="{{ $padL }}" x2="{{ $w - 8 }}" y1="{{ $y($g) }}" y2="{{ $y($g) }}" stroke="#E3DDD0" stroke-width="1"/>
                <text x="{{ $padL - 6 }}" y="{{ $y($g) + 4 }}" text-anchor="end">{{ $g * 100 }}%</text>
            @endforeach
            @foreach ($daily as $i => $d)
                @php $cx = $padL + $slot * $i + $slot / 2; $line[] = round($cx, 1).','.round($y($d['cumulative']), 1); @endphp
                <rect x="{{ $cx - $barW / 2 }}" y="{{ $y($d['accuracy']) }}" width="{{ $barW }}" height="{{ max(1, $padT + $plotH - $y($d['accuracy'])) }}" rx="3" fill="#C8DFDB"><title>{{ $d['date'] }}: {{ $pct($d['accuracy']) }} of {{ $d['reviewed'] }} reviewed</title></rect>
                @if ($n <= 16 || $i % 2 === 0)
                    <text x="{{ $cx }}" y="{{ $h - 8 }}" text-anchor="middle">{{ \Carbon\Carbon::parse($d['date'])->format('j M') }}</text>
                @endif
            @endforeach
            <polyline points="{{ implode(' ', $line) }}" fill="none" stroke="#3368A0" stroke-width="2"/>
            @foreach ($line as $point)@php [$px, $py] = explode(',', $point); @endphp<circle cx="{{ $px }}" cy="{{ $py }}" r="3" fill="#3368A0"/>@endforeach
        </svg>
        <div class="table-wrap" style="margin-top:16px">
            <table class="table">
                <thead><tr><th>Day</th><th class="num">Reviewed</th><th class="num">Correct</th><th class="num">Corrections</th><th class="num">Accuracy</th><th class="num">Cumulative</th></tr></thead>
                <tbody>
                @foreach (array_reverse($daily) as $d)
                    <tr><td>{{ \Carbon\Carbon::parse($d['date'])->format('D j M') }}</td><td class="num">{{ $d['reviewed'] }}</td><td class="num">{{ $d['correct'] }}</td><td class="num">{{ $d['corrections'] }}</td><td class="num">{{ $pct($d['accuracy']) }}</td><td class="num">{{ $pct($d['cumulative']) }}</td></tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>

<div class="grid grid-2" style="margin-top:16px">
    <div class="card">
        <div class="card-head"><h2>Corrections per category</h2><span class="small muted">{{ $totalCorrections }} corrections in total</span></div>
        @if (empty($categoryCorrections))
            <div class="empty">No category has been corrected yet.</div>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Category</th><th class="num">Corrected to</th><th class="num">Corrected from</th></tr></thead>
                    <tbody>
                    @foreach ($categoryCorrections as $slug => $c)
                        <tr><td>{{ $categories[$slug] ?? $slug }}</td><td class="num">{{ $c['corrected_to'] }}</td><td class="num">{{ $c['corrected_from'] }}</td></tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            <p class="small muted" style="margin-top:8px">Corrected to: the category was the right answer. Corrected from: the classifier wrongly chose it.</p>
        @endif
    </div>
    <div class="card">
        <div class="card-head"><h2>Top learned terms</h2><span class="small muted">Weight added by corrections</span></div>
        @forelse ($topTerms as $label => $terms)
            <div style="margin-bottom:12px">
                <h3 style="margin-bottom:6px">{{ $categories[$label] ?? $label }}</h3>
                @foreach ($terms as $term)<span class="chip learned">{{ $term->term }} <small>+{{ $term->learned_count }}</small></span>@endforeach
            </div>
        @empty
            <div class="empty">Nothing learned yet. Correct a ticket and its words will appear here.</div>
        @endforelse
    </div>
</div>

@if ($recent->isNotEmpty())
<div class="card" style="margin-top:16px">
    <div class="card-head"><h2>Latest corrections</h2></div>
    <div class="table-wrap"><table class="table">
        <thead><tr><th>Ticket</th><th>Field</th><th>Change</th><th>By</th></tr></thead>
        <tbody>
        @foreach ($recent as $c)
            <tr><td><a href="{{ route('tickets.show', $c->ticket_id) }}">{{ \Illuminate\Support\Str::limit($c->ticket?->subject, 55) }}</a></td><td>{{ ucfirst($c->dimension) }}</td><td>{{ $c->from_label }} to <strong>{{ $c->to_label }}</strong></td><td>{{ $c->user?->name ?? 'system' }}</td></tr>
        @endforeach
        </tbody>
    </table></div>
</div>
@endif
@endsection
