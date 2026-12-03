@php
    $map = [
        'routed' => ['Routed', 'badge-ok'],
        'needs_review' => ['Needs review', 'badge-warn'],
        'reviewed' => ['Reviewed', 'badge-brand'],
    ];
    [$text, $class] = $map[$status];
@endphp
<span class="badge {{ $class }}">{{ $text }}</span>
