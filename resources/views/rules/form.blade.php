@extends('layouts.app')
@section('title', $rule->exists ? 'Edit rule' : 'New rule')
@section('content')
<div class="page-head"><div><h1>{{ $rule->exists ? 'Edit rule' : 'New rule' }}</h1><p class="lede">A keyword matches a whole word, case-insensitive, with plural and common endings (refund also matches refunds and refunded). A regex is matched against subject and message.</p></div></div>
<form method="POST" action="{{ $rule->exists ? route('rules.update', $rule) : route('rules.store') }}" class="card" style="max-width:720px">
    @csrf
    @if ($rule->exists) @method('PUT') @endif
    <div class="field">
        <label for="name">Name</label>
        <input class="input" id="name" name="name" value="{{ old('name', $rule->name) }}" required maxlength="80">
        @error('name')<span class="error">{{ $message }}</span>@enderror
    </div>
    <div class="row">
        <div class="field">
            <label for="match_type">Match type</label>
            <select class="select" id="match_type" name="match_type">
                @foreach (['keyword', 'regex'] as $t)<option value="{{ $t }}" @selected(old('match_type', $rule->match_type) === $t)>{{ $t }}</option>@endforeach
            </select>
            @error('match_type')<span class="error">{{ $message }}</span>@enderror
        </div>
        <div class="field">
            <label for="pattern">Pattern</label>
            <input class="input" id="pattern" name="pattern" value="{{ old('pattern', $rule->pattern) }}" required maxlength="120">
            @error('pattern')<span class="error">{{ $message }}</span>@enderror
        </div>
    </div>
    <h3 style="margin-bottom:12px">Forces</h3>
    <div class="row">
        <div class="field"><label for="category">Category</label>
            <select class="select" id="category" name="category"><option value="">Leave to the classifier</option>
                @foreach ($categories as $slug => $name)<option value="{{ $slug }}" @selected(old('category', $rule->category) === $slug)>{{ $name }}</option>@endforeach
            </select>@error('category')<span class="error">{{ $message }}</span>@enderror</div>
        <div class="field"><label for="priority">Priority</label>
            <select class="select" id="priority" name="priority"><option value="">Leave to the classifier</option>
                @foreach ($priorities as $p)<option value="{{ $p }}" @selected(old('priority', $rule->priority) === $p)>{{ ucfirst($p) }}</option>@endforeach
            </select>@error('priority')<span class="error">{{ $message }}</span>@enderror</div>
        <div class="field"><label for="team">Team</label>
            <select class="select" id="team" name="team"><option value="">Leave to the classifier</option>
                @foreach ($teams as $slug => $name)<option value="{{ $slug }}" @selected(old('team', $rule->team) === $slug)>{{ $name }}</option>@endforeach
            </select>@error('team')<span class="error">{{ $message }}</span>@enderror</div>
    </div>
    <div class="row">
        <div class="field">
            <label for="position">Position</label>
            <input class="input" id="position" type="number" min="0" max="9999" name="position" value="{{ old('position', $rule->position) }}">
            <span class="hint">Lower runs first and wins a conflict.</span>
            @error('position')<span class="error">{{ $message }}</span>@enderror
        </div>
        <div class="field">
            <label for="active">State</label>
            <select class="select" id="active" name="active">
                <option value="1" @selected((string) old('active', (int) $rule->active) === '1')>Active</option>
                <option value="0" @selected((string) old('active', (int) $rule->active) === '0')>Off</option>
            </select>
        </div>
    </div>
    <button class="btn" type="submit">Save rule</button>
    <a class="btn btn-quiet" href="{{ route('rules.index') }}">Cancel</a>
</form>
@endsection
