@php $threshold = config('classifier.thresholds.'.$dimension, 0.5); @endphp
<div style="display:flex;align-items:center;gap:10px">
    <div class="meter {{ $value < $threshold ? 'low' : '' }}" style="width:90px" aria-hidden="true"><span style="width: {{ round($value * 100) }}%"></span></div>
    <span class="tnum small muted">{{ round($value * 100) }}%</span>
</div>
