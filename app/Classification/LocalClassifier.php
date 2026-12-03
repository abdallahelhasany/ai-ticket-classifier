<?php

namespace App\Classification;

use App\Models\LabelStat;
use App\Models\TermWeight;

/**
 * Multinomial naive Bayes over term counts, with the weights kept in the database.
 *
 * score(label) = log P(label) + temper * sum over known terms of n_t * log P(term | label)
 * P(term | label) = (count + a) / (tokens(label) + a * |V|)
 * temper = 1 / sqrt(known term occurrences). Plain naive Bayes is badly over-confident on
 * longer text, because it treats every word as independent evidence. The temper keeps the
 * posterior honest without changing which label wins.
 * confidence = softmax(score) of the winning label, so it is always within 0..1.
 *
 * This is not a language model. It only knows the words it has been seeded or corrected with.
 */
final class LocalClassifier implements Classifier
{
    public function __construct(private readonly Tokenizer $tokenizer) {}

    public function name(): string
    {
        return 'local';
    }

    public function classify(string $text): Classification
    {
        $counts = $this->tokenizer->counts($text);

        $results = [];
        foreach (config('classifier.dimensions') as $dimension) {
            $results[$dimension] = $this->scoreDimension($dimension, $counts);
        }

        return new Classification($results, $this->name());
    }

    /** @param array<string, int> $counts */
    private function scoreDimension(string $dimension, array $counts): DimensionResult
    {
        $stats = LabelStat::query()->where('dimension', $dimension)->get();

        if ($stats->isEmpty()) {
            throw new ClassifierException("The local model has no training data for \"{$dimension}\". Run: php artisan classifier:seed");
        }

        $alpha = (float) config('classifier.smoothing');
        $totalDocs = max(1, (int) $stats->sum('docs'));
        $vocabulary = max(1, TermWeight::query()->where('dimension', $dimension)->distinct()->count('term'));

        $rows = $counts === []
            ? collect()
            : TermWeight::query()->where('dimension', $dimension)->whereIn('term', array_keys($counts))->get()->groupBy('term');

        $known = [];
        foreach ($counts as $term => $occurrences) {
            if (isset($rows[$term]) && $rows[$term]->sum(fn (TermWeight $w) => $w->total()) > 0) {
                $known[$term] = $occurrences;
            }
        }

        $temper = 1 / sqrt(max(1, array_sum($known)));

        $scores = [];
        $logLikelihood = [];
        foreach ($stats as $stat) {
            $denominator = $stat->tokens + $alpha * $vocabulary;
            $score = log(max(1, $stat->docs) / $totalDocs);

            foreach ($known as $term => $occurrences) {
                $weight = $rows[$term]->firstWhere('label', $stat->label);
                $count = $weight ? $weight->total() : 0;
                $lp = log(($count + $alpha) / $denominator);
                $logLikelihood[$stat->label][$term] = $lp;
                $score += $temper * $occurrences * $lp;
            }

            $scores[$stat->label] = $score;
        }

        arsort($scores);
        $max = max($scores);
        $exp = array_map(fn (float $s) => exp($s - $max), $scores);
        $sum = array_sum($exp);
        $posterior = array_map(fn (float $e) => $e / $sum, $exp);

        $labels = array_keys($scores);
        $winner = $labels[0];
        $runnerUp = $labels[1] ?? null;

        $terms = [];
        foreach ($known as $term => $occurrences) {
            $against = $runnerUp ? $logLikelihood[$runnerUp][$term] : 0.0;
            $contribution = $temper * $occurrences * ($logLikelihood[$winner][$term] - $against);
            if ($contribution > 0) {
                $weight = $rows[$term]->firstWhere('label', $winner);
                $terms[] = [
                    'term' => $term,
                    'weight' => round($contribution, 3),
                    'learned' => (bool) ($weight && $weight->learned_count > 0),
                ];
            }
        }
        usort($terms, fn ($a, $b) => $b['weight'] <=> $a['weight']);

        $alternatives = [];
        foreach (array_slice($labels, 0, 3) as $label) {
            $alternatives[] = ['label' => $label, 'probability' => round($posterior[$label], 4)];
        }

        return new DimensionResult(
            dimension: $dimension,
            label: $winner,
            confidence: round(min(1.0, max(0.0, $posterior[$winner])), 4),
            source: 'model',
            terms: array_slice($terms, 0, 6),
            alternatives: $alternatives,
        );
    }
}
