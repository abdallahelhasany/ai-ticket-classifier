@extends('layouts.app')
@section('title', 'Rules')
@section('content')
<div class="page-head">
    <div><h1>Rules</h1><p class="lede">Rules run after the classifier and always win. For each field, the first matching rule by position decides it, with 100% confidence.</p></div>
    <a class="btn" href="{{ route('rules.create') }}">New rule</a>
</div>
@if ($rules->isEmpty())
    <div class="empty">No rules yet.</div>
@else
<div class="table-wrap"><table class="table">
    <thead><tr><th class="num">Position</th><th>Rule</th><th>When the text matches</th><th>Forces</th><th class="num">Hits</th><th>State</th><th></th></tr></thead>
    <tbody>
    @foreach ($rules as $rule)
        <tr>
            <td class="num">{{ $rule->position }}</td>
            <td><strong>{{ $rule->name }}</strong></td>
            <td><span class="badge">{{ $rule->match_type }}</span> <code>{{ $rule->pattern }}</code></td>
            <td class="small">
                @if($rule->category)Category {{ $categories[$rule->category] ?? $rule->category }}<br>@endif
                @if($rule->priority)Priority {{ ucfirst($rule->priority) }}<br>@endif
                @if($rule->team)Team {{ $teams[$rule->team] ?? $rule->team }}@endif
            </td>
            <td class="num">{{ $rule->hits }}</td>
            <td><span class="badge {{ $rule->active ? 'badge-ok' : '' }}">{{ $rule->active ? 'Active' : 'Off' }}</span></td>
            <td style="white-space:nowrap">
                <a class="btn btn-quiet" href="{{ route('rules.edit', $rule) }}">Edit</a>
                <form method="POST" action="{{ route('rules.destroy', $rule) }}" style="display:inline" onsubmit="return confirm('Delete this rule?')">@csrf @method('DELETE')<button class="btn btn-quiet" type="submit">Delete</button></form>
            </td>
        </tr>
    @endforeach
    </tbody>
</table></div>
@endif
@endsection
