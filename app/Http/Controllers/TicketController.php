<?php

namespace App\Http\Controllers;

use App\Actions\ClassifyTicket;
use App\Actions\ReviewTicket;
use App\Classification\ClassifierException;
use App\Http\Requests\ReviewTicketRequest;
use App\Http\Requests\StoreTicketRequest;
use App\Models\Category;
use App\Models\Team;
use App\Models\Ticket;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class TicketController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Ticket::class);

        $filters = $request->validate([
            'status' => ['nullable', 'in:routed,needs_review,reviewed'],
            'category' => ['nullable', 'string', 'max:32'],
        ]);

        $tickets = Ticket::query()
            ->when($filters['status'] ?? null, fn ($q, $v) => $q->where('status', $v))
            ->when($filters['category'] ?? null, fn ($q, $v) => $q->where('category', $v))
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('tickets.index', [
            'tickets' => $tickets,
            'filters' => $filters,
            'categories' => Category::query()->orderBy('name')->pluck('name', 'slug'),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Ticket::class);

        return view('tickets.create');
    }

    public function store(StoreTicketRequest $request, ClassifyTicket $classify): RedirectResponse
    {
        try {
            $ticket = $classify->handle(
                $request->validated('subject'),
                $request->validated('body'),
                $request->validated('requester'),
            );
        } catch (ClassifierException $e) {
            return back()->withInput()->withErrors(['body' => $e->getMessage()]);
        }

        return redirect()->route('tickets.show', $ticket)->with('status', $ticket->needsReview()
            ? 'Classified, but confidence is low so the ticket is waiting for review.'
            : 'Ticket classified and routed.');
    }

    public function show(Ticket $ticket): View
    {
        Gate::authorize('view', $ticket);

        return view('tickets.show', [
            'ticket' => $ticket->load(['corrections', 'reviewer']),
            'categories' => Category::query()->orderBy('name')->pluck('name', 'slug'),
            'teams' => Team::query()->orderBy('name')->pluck('name', 'slug'),
            'priorities' => config('classifier.priorities'),
        ]);
    }

    public function review(ReviewTicketRequest $request, Ticket $ticket, ReviewTicket $review): RedirectResponse
    {
        $summary = $review->handle($ticket, $request->validated(), $request->user());

        $message = match (true) {
            $summary['applied'] > 0 => 'Saved. The correction was recorded and the model learned from it.',
            $summary['reverted'] > 0 => 'Saved. An earlier correction was withdrawn and its learning removed.',
            default => 'Saved. The prediction was confirmed.',
        };

        return redirect()->route('tickets.show', $ticket)->with('status', $message);
    }
}
