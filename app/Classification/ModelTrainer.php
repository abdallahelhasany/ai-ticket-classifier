<?php

namespace App\Classification;

use App\Models\LabelStat;
use App\Models\TermWeight;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * The only writer of the naive-Bayes tables. Every change is a signed delta so a correction
 * can be reverted exactly.
 */
final class ModelTrainer
{
    public function __construct(private readonly Tokenizer $tokenizer) {}

    /**
     * Rebuild the seeded model from a corpus of [text, category, priority, team] rows.
     * Learned weights are discarded.
     *
     * @param  array<int, array{0: string, 1: string, 2: string, 3: string}>  $corpus
     */
    public function seed(array $corpus): void
    {
        DB::transaction(function () use ($corpus) {
            TermWeight::query()->delete();
            LabelStat::query()->delete();

            foreach ($corpus as [$text, $category, $priority, $team]) {
                $counts = $this->tokenizer->counts($text);
                foreach (['category' => $category, 'priority' => $priority, 'team' => $team] as $dimension => $label) {
                    $this->adjust($dimension, $label, $counts, 'seed_count', 1);
                }
            }
        });
    }

    /**
     * Add (or with negative deltas remove) term weight for one label.
     *
     * @param  array<string, int>  $termDeltas  term => signed amount
     * @param  'seed_count'|'learned_count'  $column
     */
    public function adjust(string $dimension, string $label, array $termDeltas, string $column, int $docsDelta): void
    {
        DB::transaction(function () use ($dimension, $label, $termDeltas, $column, $docsDelta) {
            $tokenDelta = 0;

            foreach ($termDeltas as $term => $delta) {
                $this->bump($dimension, $label, (string) $term, $column, $delta);
                $tokenDelta += $delta;
            }

            $this->bumpStat($dimension, $label, $docsDelta, $tokenDelta);

            if ($tokenDelta < 0) {
                // A fully reverted term leaves no empty row behind, so it stops counting towards the vocabulary.
                TermWeight::query()
                    ->where(['dimension' => $dimension, 'label' => $label, 'seed_count' => 0, 'learned_count' => 0])
                    ->whereIn('term', array_map('strval', array_keys($termDeltas)))
                    ->delete();
            }
        });
    }

    private function bump(string $dimension, string $label, string $term, string $column, int $delta): void
    {
        $where = ['dimension' => $dimension, 'label' => $label, 'term' => $term];

        $touched = $this->applyDelta(TermWeight::query()->where($where), $column, $delta);

        if ($touched === 0 && $delta > 0) {
            try {
                TermWeight::query()->create([...$where, $column => $delta]);
            } catch (UniqueConstraintViolationException) {
                $this->applyDelta(TermWeight::query()->where($where), $column, $delta);
            }
        }
    }

    private function bumpStat(string $dimension, string $label, int $docsDelta, int $tokenDelta): void
    {
        $where = ['dimension' => $dimension, 'label' => $label];

        $query = fn () => LabelStat::query()->where($where);

        if (! $query()->exists()) {
            try {
                LabelStat::query()->create([...$where, 'docs' => max(0, $docsDelta), 'tokens' => max(0, $tokenDelta)]);

                return;
            } catch (UniqueConstraintViolationException) {
                // created concurrently, fall through to the increment
            }
        }

        $this->applyDelta($query(), 'docs', $docsDelta);
        $this->applyDelta($query(), 'tokens', $tokenDelta);
    }

    /** Add a signed delta without ever going below zero, in one portable statement. */
    private function applyDelta($query, string $column, int $delta): int
    {
        if ($delta === 0) {
            return $query->count();
        }

        $amount = abs($delta);

        if ($delta > 0) {
            return $query->update([$column => DB::raw("$column + $amount")]);
        }

        return $query->update([$column => DB::raw("CASE WHEN $column >= $amount THEN $column - $amount ELSE 0 END")]);
    }
}
