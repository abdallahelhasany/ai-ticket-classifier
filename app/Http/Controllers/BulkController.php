<?php

namespace App\Http\Controllers;

use App\Actions\ClassifyBulk;
use App\Actions\ParseBulkInput;
use App\Http\Requests\BulkClassifyRequest;
use App\Models\Ticket;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class BulkController extends Controller
{
    public function create(): View
    {
        Gate::authorize('create', Ticket::class);

        return view('bulk', ['result' => null, 'limit' => config('classifier.bulk_limit')]);
    }

    public function store(BulkClassifyRequest $request, ParseBulkInput $parser, ClassifyBulk $bulk): View
    {
        $parsed = $parser->handle($request->input('pasted'), $request->file('file'));
        $limit = (int) config('classifier.bulk_limit');

        if (count($parsed['rows']) > $limit) {
            return view('bulk', ['result' => null, 'limit' => $limit])
                ->withErrors(['pasted' => "A bulk run is limited to {$limit} tickets. This input has ".count($parsed['rows']).'.']);
        }

        $outcome = $bulk->handle($parsed['rows']);

        return view('bulk', [
            'result' => ['tickets' => $outcome['tickets'], 'failed' => $outcome['failed'], 'skipped' => $parsed['skipped']],
            'limit' => $limit,
        ]);
    }
}
