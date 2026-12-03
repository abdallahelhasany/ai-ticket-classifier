<?php

namespace Tests\Unit;

use App\Classification\TicketClassifier;
use App\Models\ClassificationRule;
use Tests\TestCase;

class RuleEngineTest extends TestCase
{
    private function rule(array $attributes): ClassificationRule
    {
        return ClassificationRule::query()->create([
            'name' => 'Rule', 'match_type' => 'keyword', 'position' => 0, 'active' => true, ...$attributes,
        ]);
    }

    private function classify(string $text)
    {
        return app(TicketClassifier::class)->classify($text);
    }

    public function test_a_rule_beats_the_learned_model(): void
    {
        $text = 'The package arrived damaged and the courier lost the box, I want a refund';
        $this->assertSame('shipping', $this->classify($text)->get('category')->label);

        $this->rule(['name' => 'Refunds', 'pattern' => 'refund', 'category' => 'billing', 'team' => 'finance']);

        $result = $this->classify($text);
        $this->assertSame('billing', $result->get('category')->label);
        $this->assertSame('finance', $result->get('team')->label);
        $this->assertSame(1.0, $result->get('category')->confidence);
        $this->assertSame('rule', $result->get('category')->source);
        $this->assertSame('Refunds', $result->get('category')->rule);
    }

    public function test_a_rule_only_replaces_the_fields_it_forces(): void
    {
        $this->rule(['pattern' => 'outage', 'priority' => 'urgent']);

        $result = $this->classify('Payment failed, card declined, this looks like an outage');

        $this->assertSame('urgent', $result->get('priority')->label);
        $this->assertSame('model', $result->get('category')->source);
        $this->assertSame('billing', $result->get('category')->label);
    }

    public function test_keyword_matches_whole_words_with_common_endings_only(): void
    {
        $this->rule(['pattern' => 'refund', 'category' => 'billing']);

        $this->assertSame('rule', $this->classify('Refunds are slow')->get('category')->source);
        $this->assertSame('rule', $this->classify('I was REFUNDED twice')->get('category')->source);
        $this->assertSame('model', $this->classify('Is the prefund fee waived?')->get('category')->source);
    }

    public function test_lower_position_wins_a_conflict_per_field(): void
    {
        $this->rule(['name' => 'Late', 'pattern' => 'contract', 'category' => 'general', 'position' => 20]);
        $this->rule(['name' => 'First', 'pattern' => 'contract', 'category' => 'billing', 'team' => 'finance', 'position' => 5]);

        $result = $this->classify('Question about my contract');

        $this->assertSame('billing', $result->get('category')->label);
        $this->assertSame('First', $result->get('category')->rule);
    }

    public function test_inactive_rules_are_ignored(): void
    {
        $this->rule(['pattern' => 'refund', 'category' => 'billing', 'active' => false]);

        $this->assertSame('model', $this->classify('refund please')->get('category')->source);
    }

    public function test_regex_rules_match_and_hits_are_counted_once_per_classification(): void
    {
        $rule = $this->rule(['match_type' => 'regex', 'pattern' => 'order\s+#?\d{4,}', 'category' => 'shipping', 'team' => 'logistics']);

        $result = $this->classify('Question about order #48213');

        $this->assertSame('shipping', $result->get('category')->label);
        $this->assertSame('logistics', $result->get('team')->label);
        $this->assertSame(1, $rule->fresh()->hits);
    }

    public function test_rule_decided_fields_never_trigger_review(): void
    {
        $this->rule(['pattern' => 'zork', 'category' => 'billing', 'priority' => 'low', 'team' => 'finance']);

        $classifier = app(TicketClassifier::class);

        $this->assertSame([], $classifier->reviewReasons($classifier->classify('zork')));
    }
}
