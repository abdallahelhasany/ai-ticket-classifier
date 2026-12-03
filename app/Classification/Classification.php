<?php

namespace App\Classification;

final class Classification
{
    /** @param array<string, DimensionResult> $results keyed by dimension */
    public function __construct(
        public readonly array $results,
        public readonly string $driver,
    ) {}

    public function get(string $dimension): DimensionResult
    {
        return $this->results[$dimension];
    }

    public function with(DimensionResult $result): self
    {
        return new self([...$this->results, $result->dimension => $result], $this->driver);
    }

    /** @return array<string, array<string, mixed>> */
    public function toArray(): array
    {
        return array_map(fn (DimensionResult $r) => $r->toArray(), $this->results);
    }
}
