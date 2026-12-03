<?php

namespace App\Classification;

/** The classifier plus the rules layer: this is what the application calls. */
final class TicketClassifier
{
    public function __construct(
        private readonly Classifier $classifier,
        private readonly RuleEngine $rules,
    ) {}

    public function driver(): string
    {
        return $this->classifier->name();
    }

    public function classify(string $text): Classification
    {
        return $this->rules->apply($text, $this->classifier->classify($text));
    }

    /**
     * Reasons the ticket must be reviewed by a person. Empty means it can be routed.
     *
     * @return array<int, string>
     */
    public function reviewReasons(Classification $classification): array
    {
        $reasons = [];

        foreach (config('classifier.thresholds') as $dimension => $threshold) {
            $result = $classification->get($dimension);

            if (! $result->isRule() && $result->confidence < $threshold) {
                $reasons[] = sprintf(
                    '%s confidence %d%% is below the %d%% threshold',
                    $dimension,
                    round($result->confidence * 100),
                    round($threshold * 100),
                );
            }
        }

        return $reasons;
    }
}
