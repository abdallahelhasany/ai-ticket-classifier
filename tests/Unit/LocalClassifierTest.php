<?php

namespace Tests\Unit;

use App\Classification\ClassifierException;
use App\Classification\LocalClassifier;
use App\Classification\Tokenizer;
use App\Models\LabelStat;
use Tests\TestCase;

class LocalClassifierTest extends TestCase
{
    private function classify(string $text)
    {
        return app(LocalClassifier::class)->classify($text);
    }

    public function test_billing_flavoured_ticket_lands_in_billing_with_high_confidence(): void
    {
        $result = $this->classify('My payment was declined at checkout');

        $this->assertSame('billing', $result->get('category')->label);
        $this->assertSame('finance', $result->get('team')->label);
        $this->assertGreaterThan(0.8, $result->get('category')->confidence);
    }

    public function test_shipping_and_technical_tickets_land_in_their_categories(): void
    {
        $this->assertSame('shipping', $this->classify('Where is my package, tracking shows nothing')->get('category')->label);
        $this->assertSame('technical', $this->classify('Exporting a report ends with a timeout error')->get('category')->label);
    }

    public function test_urgent_wording_raises_priority(): void
    {
        $this->assertSame('urgent', $this->classify('The site is down and our customers cannot order, outage')->get('priority')->label);
    }

    public function test_text_with_no_known_words_has_low_confidence_everywhere(): void
    {
        $result = $this->classify('Zork frabble quux');

        $this->assertLessThan(0.5, $result->get('category')->confidence);
        $this->assertLessThan(0.5, $result->get('team')->confidence);
        $this->assertSame([], $result->get('category')->terms);
    }

    public function test_confidence_is_always_between_zero_and_one(): void
    {
        $texts = [
            '',
            'refund',
            str_repeat('refund invoice payment charged billing ', 400),
            'package damaged tracking courier '.str_repeat('urgent ', 200),
            'ünïcödé 中文 ؟؟ !!!',
        ];

        foreach ($texts as $text) {
            foreach ($this->classify($text)->results as $result) {
                $this->assertGreaterThanOrEqual(0.0, $result->confidence);
                $this->assertLessThanOrEqual(1.0, $result->confidence);
            }
        }
    }

    public function test_alternatives_are_sorted_and_the_winner_is_first(): void
    {
        $result = $this->classify('I was charged twice, please refund the payment')->get('category');

        $this->assertSame($result->label, $result->alternatives[0]['label']);
        $this->assertGreaterThanOrEqual($result->alternatives[1]['probability'], $result->alternatives[0]['probability']);
    }

    public function test_explanation_only_names_terms_that_exist_in_the_ticket(): void
    {
        $text = 'The payment failed and my card was declined at checkout';
        $tokens = (new Tokenizer)->tokens($text);

        $result = $this->classify($text);

        foreach ($result->results as $dimension) {
            $this->assertNotEmpty($dimension->terms);
            foreach ($dimension->terms as $term) {
                $this->assertContains($term['term'], $tokens);
            }
        }
        $this->assertContains('declined', array_column($result->get('category')->terms, 'term'));
    }

    public function test_classification_is_deterministic(): void
    {
        $this->assertEquals($this->classify('My order has not arrived'), $this->classify('My order has not arrived'));
    }

    public function test_an_untrained_model_refuses_instead_of_guessing(): void
    {
        LabelStat::query()->delete();

        $this->expectException(ClassifierException::class);
        $this->classify('anything');
    }
}
