<?php

namespace App\Classification;

interface Classifier
{
    /** Short identifier stored on every ticket: "local" or "http". */
    public function name(): string;

    /**
     * Classify free text into category, priority and team, each with a confidence in 0..1.
     *
     * @throws ClassifierException when no classification can be produced
     */
    public function classify(string $text): Classification;
}
