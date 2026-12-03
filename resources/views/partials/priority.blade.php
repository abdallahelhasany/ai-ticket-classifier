@php
    $class = ['urgent' => 'badge-danger', 'high' => 'badge-warn', 'normal' => 'badge-brand', 'low' => ''][$priority] ?? '';
@endphp
<span class="badge {{ $class }}">{{ ucfirst($priority) }}</span>
