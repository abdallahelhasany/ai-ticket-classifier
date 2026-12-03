@if ($tickets->isEmpty())
    <div class="empty">No tickets yet.</div>
@else
<div class="table-wrap">
    <table class="table">
        <thead><tr><th>Ticket</th><th>Category</th><th>Priority</th><th>Team</th><th>Confidence</th><th>Status</th></tr></thead>
        <tbody>
        @foreach ($tickets as $ticket)
            <tr>
                <td><a href="{{ route('tickets.show', $ticket) }}">{{ \Illuminate\Support\Str::limit($ticket->subject, 60) }}</a><div class="small muted">#{{ $ticket->id }} &middot; {{ $ticket->created_at->diffForHumans() }}</div></td>
                <td>{{ $categories[$ticket->category] ?? $ticket->category }}</td>
                <td>@include('partials.priority', ['priority' => $ticket->priority])</td>
                <td>{{ \Illuminate\Support\Str::headline($ticket->team) }}</td>
                <td>@include('partials.confidence', ['value' => $ticket->category_confidence, 'dimension' => 'category'])</td>
                <td>@include('partials.status', ['status' => $ticket->status])</td>
            </tr>
        @endforeach
        </tbody>
    </table>
</div>
@endif
