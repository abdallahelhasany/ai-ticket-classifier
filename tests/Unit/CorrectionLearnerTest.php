<?php

namespace Tests\Unit;

use App\Actions\ClassifyTicket;
use App\Actions\ReviewTicket;
use App\Classification\LocalClassifier;
use App\Models\Correction;
use App\Models\LabelStat;
use App\Models\TermWeight;
use App\Models\Ticket;
use Tests\TestCase;

class CorrectionLearnerTest extends TestCase
{
    private function ticket(string $subject = 'Warranty claim', string $body = 'My warranty claim is still pending after the inspection'): Ticket
    {
        return app(ClassifyTicket::class)->handle($subject, $body);
    }

    private function review(Ticket $ticket, array $changes = []): array
    {
        return app(ReviewTicket::class)->handle($ticket, [
            'category' => $ticket->category,
            'priority' => $ticket->priority,
            'team' => $ticket->team,
            ...$changes,
        ], $this->agent());
    }

    private function learned(string $dimension, string $label, string $term): int
    {
        return (int) TermWeight::query()->where(compact('dimension', 'label', 'term'))->value('learned_count');
    }

    public function test_a_correction_changes_how_a_similar_ticket_is_classified(): void
    {
        $first = $this->ticket();
        $this->assertNotSame('shipping', $first->category);

        $this->review($first, ['category' => 'shipping', 'team' => 'logistics']);

        $similar = $this->ticket('Another warranty claim', 'Status of our warranty claim please');
        $this->assertSame('shipping', $similar->category);
        $this->assertSame('logistics', $similar->team);
        $this->assertGreaterThan($first->category_confidence, $similar->category_confidence);
    }

    public function test_the_correction_adds_the_configured_weight_for_each_distinct_term(): void
    {
        $ticket = $this->ticket();
        $weight = config('classifier.learning.weight');

        $this->review($ticket, ['category' => 'shipping']);

        $this->assertSame($weight, $this->learned('category', 'shipping', 'warranty'));
        $this->assertSame($weight, $this->learned('category', 'shipping', 'inspection'));
        $this->assertSame(0, $this->learned('category', 'billing', 'warranty'));
        $this->assertSame(1, Correction::query()->count());
    }

    public function test_the_same_correction_twice_does_not_double_count(): void
    {
        $ticket = $this->ticket();
        $this->review($ticket, ['category' => 'shipping']);
        $afterFirst = $this->learned('category', 'shipping', 'warranty');
        $docs = LabelStat::query()->where(['dimension' => 'category', 'label' => 'shipping'])->value('docs');

        $summary = $this->review($ticket->fresh(), ['category' => 'shipping']);

        $this->assertSame(['applied' => 0, 'reverted' => 0, 'unchanged' => 3], $summary);
        $this->assertSame($afterFirst, $this->learned('category', 'shipping', 'warranty'));
        $this->assertSame($docs, LabelStat::query()->where(['dimension' => 'category', 'label' => 'shipping'])->value('docs'));
        $this->assertSame(1, Correction::query()->count());
    }

    public function test_changing_a_correction_removes_the_old_learning_and_applies_the_new(): void
    {
        $ticket = $this->ticket();
        $this->review($ticket, ['category' => 'shipping']);
        $this->review($ticket->fresh(), ['category' => 'billing']);

        $this->assertSame(0, $this->learned('category', 'shipping', 'warranty'));
        $this->assertSame(config('classifier.learning.weight'), $this->learned('category', 'billing', 'warranty'));
        $this->assertSame('billing', Correction::query()->first()->to_label);
        $this->assertSame(1, Correction::query()->count());
    }

    public function test_returning_to_the_prediction_undoes_the_correction_completely(): void
    {
        $ticket = $this->ticket();
        $before = TermWeight::query()->orderBy('id')->get(['dimension', 'label', 'term', 'learned_count'])->toArray();
        $statsBefore = LabelStat::query()->orderBy('id')->get(['dimension', 'label', 'docs', 'tokens'])->toArray();

        $this->review($ticket, ['category' => 'shipping', 'priority' => 'urgent', 'team' => 'logistics']);
        $this->review($ticket->fresh(), ['category' => $ticket->predicted_category, 'priority' => $ticket->predicted_priority, 'team' => $ticket->predicted_team]);

        $this->assertSame(0, Correction::query()->count());
        $this->assertSame(0, (int) TermWeight::query()->sum('learned_count'));
        $this->assertSame($statsBefore, LabelStat::query()->orderBy('id')->get(['dimension', 'label', 'docs', 'tokens'])->toArray());
        $this->assertSame($before, TermWeight::query()->orderBy('id')->get(['dimension', 'label', 'term', 'learned_count'])->toArray());
    }

    public function test_confirming_a_prediction_teaches_nothing_but_marks_the_ticket_reviewed(): void
    {
        $ticket = $this->ticket('Charged twice', 'My card was charged twice for the same payment');

        $this->review($ticket);

        $this->assertSame(0, Correction::query()->count());
        $this->assertSame(0, (int) TermWeight::query()->sum('learned_count'));
        $this->assertTrue($ticket->fresh()->isReviewed());
    }

    public function test_each_field_is_learned_separately(): void
    {
        $ticket = $this->ticket();

        $summary = $this->review($ticket, ['priority' => 'urgent']);

        $this->assertSame(1, $summary['applied']);
        $this->assertSame(['priority'], Correction::query()->pluck('dimension')->all());
        $this->assertGreaterThan(0, $this->learned('priority', 'urgent', 'warranty'));
        $this->assertSame(0, $this->learned('category', $ticket->category, 'warranty'));
    }

    public function test_the_original_prediction_is_kept_after_a_correction(): void
    {
        $ticket = $this->ticket();
        $predicted = $ticket->predicted_category;

        $this->review($ticket, ['category' => 'shipping']);

        $fresh = $ticket->fresh();
        $this->assertSame($predicted, $fresh->predicted_category);
        $this->assertSame('shipping', $fresh->category);
    }

    public function test_the_local_model_prefers_learning_over_seed_data_only_when_evidence_adds_up(): void
    {
        $ticket = $this->ticket('Charged twice', 'Charged twice for payment, refund the card');
        $this->assertSame('billing', $ticket->category);

        $this->review($ticket, ['category' => 'billing']);

        $result = app(LocalClassifier::class)->classify('Charged twice for payment, refund the card');
        $this->assertSame('billing', $result->get('category')->label);
    }
}
