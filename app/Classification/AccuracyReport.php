<?php

namespace App\Classification;

use App\Models\Correction;
use App\Models\TermWeight;
use App\Models\Ticket;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Accuracy of the classifier measured against human review. A reviewed ticket counts as
 * correct when nobody had to change any of the three fields.
 */
final class AccuracyReport
{
    /**
     * @return array{
     *   reviewed: int, correct: int, accuracy: float|null,
     *   fields: array<string, array{reviewed: int, correct: int, accuracy: float|null}>,
     *   daily: array<int, array{date: string, reviewed: int, correct: int, corrections: int, accuracy: float|null, cumulative: float|null}>
     * }
     */
    public function overview(?CarbonInterface $since = null): array
    {
        $tickets = Ticket::query()
            ->whereNotNull('reviewed_at')
            ->when($since, fn ($q) => $q->where('reviewed_at', '>=', $since))
            ->with('corrections:id,ticket_id,dimension')
            ->orderBy('reviewed_at')
            ->get();

        $fields = [];
        foreach (config('classifier.dimensions') as $dimension) {
            $wrong = $tickets->filter(fn (Ticket $t) => $t->corrections->contains('dimension', $dimension))->count();
            $fields[$dimension] = [
                'reviewed' => $tickets->count(),
                'correct' => $tickets->count() - $wrong,
                'accuracy' => $this->ratio($tickets->count() - $wrong, $tickets->count()),
            ];
        }

        $correctTotal = $tickets->filter(fn (Ticket $t) => $t->corrections->isEmpty())->count();

        $cumulativeReviewed = 0;
        $cumulativeCorrect = 0;
        $daily = [];
        foreach ($tickets->groupBy(fn (Ticket $t) => $t->reviewed_at->toDateString()) as $date => $day) {
            $correct = $day->filter(fn (Ticket $t) => $t->corrections->isEmpty())->count();
            $cumulativeReviewed += $day->count();
            $cumulativeCorrect += $correct;

            $daily[] = [
                'date' => $date,
                'reviewed' => $day->count(),
                'correct' => $correct,
                'corrections' => $day->sum(fn (Ticket $t) => $t->corrections->count()),
                'accuracy' => $this->ratio($correct, $day->count()),
                'cumulative' => $this->ratio($cumulativeCorrect, $cumulativeReviewed),
            ];
        }

        return [
            'reviewed' => $tickets->count(),
            'correct' => $correctTotal,
            'accuracy' => $this->ratio($correctTotal, $tickets->count()),
            'fields' => $fields,
            'daily' => $daily,
        ];
    }

    /**
     * Corrections per category: how often each category was the correct answer, and how often
     * it was wrongly predicted.
     *
     * @return array<string, array{corrected_to: int, corrected_from: int}>
     */
    public function categoryCorrections(): array
    {
        $rows = Correction::query()->where('dimension', 'category')->get(['from_label', 'to_label']);

        $result = [];
        foreach ($rows as $row) {
            $result[$row->to_label]['corrected_to'] = ($result[$row->to_label]['corrected_to'] ?? 0) + 1;
            $result[$row->from_label]['corrected_from'] = ($result[$row->from_label]['corrected_from'] ?? 0) + 1;
        }

        foreach ($result as $label => $counts) {
            $result[$label] = ['corrected_to' => $counts['corrected_to'] ?? 0, 'corrected_from' => $counts['corrected_from'] ?? 0];
        }

        ksort($result);

        return $result;
    }

    /**
     * Terms with the most weight learned from corrections, per label.
     *
     * @return Collection<string, Collection<int, TermWeight>>
     */
    public function topLearnedTerms(string $dimension = 'category', int $limit = 8): Collection
    {
        return TermWeight::query()
            ->where('dimension', $dimension)
            ->where('learned_count', '>', 0)
            ->orderByDesc('learned_count')
            ->orderBy('term')
            ->get()
            ->groupBy('label')
            ->map(fn (Collection $terms) => $terms->take($limit)->values())
            ->sortKeys();
    }

    private function ratio(int $part, int $whole): ?float
    {
        return $whole === 0 ? null : round($part / $whole, 4);
    }
}
