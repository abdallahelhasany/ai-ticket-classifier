<?php

namespace App\Actions;

use App\Classification\CorrectionLearner;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class ReviewTicket
{
    public function __construct(private readonly CorrectionLearner $learner) {}

    /**
     * Record a person's decision on a ticket: confirm the prediction or correct any field.
     *
     * @param  array{category: string, priority: string, team: string}  $final
     * @return array{applied: int, reverted: int, unchanged: int}
     */
    public function handle(Ticket $ticket, array $final, User $reviewer): array
    {
        return DB::transaction(function () use ($ticket, $final, $reviewer) {
            $ticket = Ticket::query()->lockForUpdate()->findOrFail($ticket->id);

            $summary = $this->learner->sync($ticket, $final, $reviewer);

            $ticket->forceFill([
                'category' => $final['category'],
                'priority' => $final['priority'],
                'team' => $final['team'],
                'routed_team' => $final['team'],
                'status' => Ticket::REVIEWED,
                'reviewed_by' => $reviewer->id,
                'reviewed_at' => $ticket->reviewed_at ?? now(),
            ])->save();

            return $summary;
        });
    }
}
