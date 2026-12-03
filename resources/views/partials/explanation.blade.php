@php $dimensions = $ticket->explanation['dimensions'] ?? []; @endphp
<div class="grid grid-3">
@foreach (['category' => 'Category', 'priority' => 'Priority', 'team' => 'Team'] as $key => $title)
    @php
        $d = $dimensions[$key];
        $name = match ($key) { 'category' => $categories[$d['label']] ?? $d['label'], 'team' => $teams[$d['label']] ?? $d['label'], default => ucfirst($d['label']) };
    @endphp
    <div class="dim">
        <h3>{{ $title }}</h3>
        <div class="value">{{ $name }}</div>
        @include('partials.confidence', ['value' => $d['confidence'], 'dimension' => $key])
        <div style="margin-top:12px">
            @if ($d['source'] === 'rule')
                <span class="badge badge-mist">Rule: {{ $d['rule'] }}</span>
                <p class="small muted" style="margin-top:8px">Matched "{{ $d['terms'][0]['term'] ?? '' }}". Rules always win over the learned model.</p>
            @elseif ($d['source'] === 'http')
                <span class="badge badge-brand">HTTP model</span>
                <p class="small muted" style="margin-top:8px">The remote model does not report which words drove its answer.</p>
            @else
                <p class="small muted" style="margin-bottom:6px">Words that pushed this label ahead of the runner-up:</p>
                @forelse ($d['terms'] as $term)
                    <span class="chip {{ $term['learned'] ? 'learned' : '' }}" title="{{ $term['learned'] ? 'Includes weight learned from a correction' : 'From the seed data' }}">{{ $term['term'] }} <small>{{ number_format($term['weight'], 2) }}</small></span>
                @empty
                    <p class="small muted">None of the words in this ticket are known to the model for this field.</p>
                @endforelse
                @if (count($d['alternatives']) > 1)
                    <p class="small muted" style="margin-top:6px">Also considered:
                        @foreach (array_slice($d['alternatives'], 1) as $alt){{ $alt['label'] }} {{ round($alt['probability'] * 100) }}%{{ ! $loop->last ? ', ' : '' }}@endforeach
                    </p>
                @endif
            @endif
        </div>
    </div>
@endforeach
</div>
