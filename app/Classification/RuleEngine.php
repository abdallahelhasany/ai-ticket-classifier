<?php

namespace App\Classification;

use App\Models\ClassificationRule;

/**
 * Explicit rules that always win over whatever the classifier decided. For each field the
 * first matching rule (by position) decides it, with confidence 1.0.
 */
final class RuleEngine
{
    public function apply(string $text, Classification $classification): Classification
    {
        $decided = [];
        $matchedRules = [];

        $rules = ClassificationRule::query()->where('active', true)->orderBy('position')->orderBy('id')->get();

        foreach ($rules as $rule) {
            $outcomes = array_diff_key($rule->outcomes(), $decided);
            if ($outcomes === []) {
                continue;
            }

            if (@preg_match($rule->compiled(), $text, $match) !== 1) {
                continue;
            }

            foreach ($outcomes as $dimension => $label) {
                $decided[$dimension] = true;
                $classification = $classification->with(new DimensionResult(
                    dimension: $dimension,
                    label: $label,
                    confidence: 1.0,
                    source: 'rule',
                    terms: [['term' => mb_strtolower($match[0]), 'weight' => 1.0, 'learned' => false]],
                    alternatives: [['label' => $label, 'probability' => 1.0]],
                    rule: $rule->name,
                ));
            }

            $matchedRules[$rule->id] = true;
        }

        if ($matchedRules !== []) {
            ClassificationRule::query()->whereIn('id', array_keys($matchedRules))->increment('hits');
        }

        return $classification;
    }
}
