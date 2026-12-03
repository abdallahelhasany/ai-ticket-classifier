<?php

namespace App\Http\Controllers;

use App\Classification\TicketClassifier;
use App\Models\Category;
use App\Models\Ticket;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(TicketClassifier $classifier): View
    {
        $byStatus = Ticket::query()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return view('dashboard', [
            'driver' => $classifier->driver(),
            'counts' => [
                'total' => $byStatus->sum(),
                'needs_review' => $byStatus[Ticket::NEEDS_REVIEW] ?? 0,
                'routed' => $byStatus[Ticket::ROUTED] ?? 0,
                'reviewed' => $byStatus[Ticket::REVIEWED] ?? 0,
            ],
            'queue' => Ticket::query()->where('status', Ticket::NEEDS_REVIEW)->latest()->limit(5)->get(),
            'recent' => Ticket::query()->latest()->limit(8)->get(),
            'categories' => Category::query()->orderBy('name')->pluck('name', 'slug'),
            'perCategory' => Ticket::query()->selectRaw('category, count(*) as total')->groupBy('category')->pluck('total', 'category'),
        ]);
    }
}
