<?php

namespace App\Classification;

final class DimensionResult
{
    /**
     * @param  array<int, array{term: string, weight: float, learned: bool}>  $terms  terms that drove the decision
     * @param  array<int, array{label: string, probability: float}>  $alternatives  best labels, most likely first
     */
    public function __construct(
        public readonly string $dimension,
        public readonly string $label,
        public readonly float $confidence,
        public readonly string $source,
        public readonly array $terms = [],
        public readonly array $alternatives = [],
        public readonly ?string $rule = null,
    ) {}

    public function isRule(): bool
    {
        return $this->source === 'rule';
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'dimension' => $this->dimension,
            'label' => $this->label,
            'confidence' => $this->confidence,
            'source' => $this->source,
            'terms' => $this->terms,
            'alternatives' => $this->alternatives,
            'rule' => $this->rule,
        ];
    }
}
