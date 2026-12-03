<?php

namespace App\Classification;

use App\Models\Correction;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Turns human corrections into training signal. For a corrected field, every distinct term
 * of the ticket gains `learning.weight` for the chosen label. The applied terms are stored on
 * the correction, so changing or undoing the correction reverses exactly what it added, and
 * submitting the same correction twice changes nothing.
 */
final class CorrectionLearner
{
    public function __construct(
        private readonly Tokenizer $tokenizer,
        private readonly ModelTrainer $trainer,
    ) {}

    /**
     * Reconcile a ticket's final labels with its predictions.
     *
     * @param  array<string, string>  $final  dimension => label chosen by the reviewer
     * @return array{applied: int, reverted: int, unchanged: int}
     */
    public function sync(Ticket $ticket, array $final, ?User $by = null): array
    {
        $summary = ['applied' => 0, 'reverted' => 0, 'unchanged' => 0];

        DB::transaction(function () use ($ticket, $final, $by, &$summary) {
            $existing = $ticket->corrections()->get()->keyBy('dimension');

            foreach (config('classifier.dimensions') as $dimension) {
                $predicted = $ticket->{'predicted_'.$dimension};
                $chosen = $final[$dimension];
                $correction = $existing->get($dimension);

                if ($chosen === $predicted) {
                    if ($correction) {
                        $this->revert($correction);
                        $correction->delete();
                        $summary['reverted']++;
                    } else {
                        $summary['unchanged']++;
                    }

                    continue;
                }

                if ($correction && $correction->to_label === $chosen) {
                    $summary['unchanged']++;

                    continue;
                }

                if ($correction) {
                    $this->revert($correction);
                    $summary['reverted']++;
                }

                $this->apply($ticket, $dimension, $predicted, $chosen, $by, $correction);
                $summary['applied']++;
            }
        });

        return $summary;
    }

    private function apply(Ticket $ticket, string $dimension, string $from, string $to, ?User $by, ?Correction $replace): void
    {
        $weight = (int) config('classifier.learning.weight');
        $terms = array_slice(array_keys($this->tokenizer->counts($ticket->text())), 0, (int) config('classifier.learning.max_terms'));

        $this->trainer->adjust($dimension, $to, array_fill_keys($terms, $weight), 'learned_count', 1);

        $attributes = [
            'from_label' => $from,
            'to_label' => $to,
            'terms' => $terms,
            'weight' => $weight,
            'user_id' => $by?->id,
        ];

        if ($replace) {
            $replace->update($attributes);
        } else {
            Correction::query()->create([...$attributes, 'ticket_id' => $ticket->id, 'dimension' => $dimension]);
        }
    }

    private function revert(Correction $correction): void
    {
        $this->trainer->adjust(
            $correction->dimension,
            $correction->to_label,
            array_fill_keys($correction->terms, -$correction->weight),
            'learned_count',
            -1,
        );
    }
}
