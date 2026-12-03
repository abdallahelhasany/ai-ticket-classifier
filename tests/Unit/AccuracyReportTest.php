<?php

namespace Tests\Unit;

use App\Actions\ClassifyTicket;
use App\Actions\ReviewTicket;
use App\Classification\AccuracyReport;
use App\Models\Ticket;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class AccuracyReportTest extends TestCase
{
    private function reviewOn(string $day, string $subject, string $body, array $changes = []): Ticket
    {
        Carbon::setTestNow(Carbon::parse($day.' 10:00'));
        $ticket = app(ClassifyTicket::class)->handle($subject, $body);
        app(ReviewTicket::class)->handle($ticket, [
            'category' => $ticket->category, 'priority' => $ticket->priority, 'team' => $ticket->team, ...$changes,
        ], $this->agent());

        return $ticket;
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_an_empty_report_has_no_accuracy_instead_of_dividing_by_zero(): void
    {
        $overview = app(AccuracyReport::class)->overview();

        $this->assertSame(0, $overview['reviewed']);
        $this->assertNull($overview['accuracy']);
        $this->assertSame([], $overview['daily']);
    }

    public function test_accuracy_counts_a_ticket_wrong_if_any_field_was_corrected(): void
    {
        $this->reviewOn('2026-11-20', 'Payment declined', 'My payment was declined at checkout');
        $this->reviewOn('2026-11-20', 'Charged twice', 'I was charged twice for my subscription this month');
        $this->reviewOn('2026-11-20', 'Parcel', 'Where is my package, tracking shows nothing', ['category' => 'billing']);
        $this->reviewOn('2026-11-20', 'Parcel two', 'The package arrived damaged', ['priority' => 'urgent', 'team' => 'finance']);

        $overview = app(AccuracyReport::class)->overview();

        $this->assertSame(4, $overview['reviewed']);
        $this->assertSame(2, $overview['correct']);
        $this->assertSame(0.5, $overview['accuracy']);
        $this->assertSame(0.75, $overview['fields']['category']['accuracy']);
        $this->assertSame(0.75, $overview['fields']['priority']['accuracy']);
        $this->assertSame(0.75, $overview['fields']['team']['accuracy']);
        $this->assertSame(3, $overview['daily'][0]['corrections']);
    }

    public function test_daily_and_cumulative_figures_follow_review_dates(): void
    {
        $this->reviewOn('2026-11-20', 'Payment declined', 'My payment was declined at checkout', ['category' => 'general']);
        $this->reviewOn('2026-11-21', 'Charged twice', 'I was charged twice for my subscription this month');
        $this->reviewOn('2026-11-21', 'Declined again', 'My payment was declined at checkout');

        $daily = app(AccuracyReport::class)->overview()['daily'];

        $this->assertSame(['2026-11-20', '2026-11-21'], array_column($daily, 'date'));
        $this->assertSame([0.0, 1.0], array_column($daily, 'accuracy'));
        $this->assertSame([0.0, 0.6667], array_column($daily, 'cumulative'));
        $this->assertSame([1, 2], array_column($daily, 'reviewed'));
    }

    public function test_unreviewed_tickets_are_not_counted(): void
    {
        app(ClassifyTicket::class)->handle('Parcel', 'Where is my package, tracking shows nothing');

        $this->assertSame(0, app(AccuracyReport::class)->overview()['reviewed']);
    }

    public function test_per_category_corrections_count_both_directions(): void
    {
        $a = $this->reviewOn('2026-11-20', 'Parcel', 'Where is my package, tracking shows nothing', ['category' => 'billing']);
        $this->reviewOn('2026-11-20', 'Parcel two', 'The package arrived damaged', ['category' => 'billing']);
        $this->reviewOn('2026-11-20', 'Payment', 'My payment was declined at checkout', ['category' => 'general']);

        $result = app(AccuracyReport::class)->categoryCorrections();

        $this->assertSame(['corrected_to' => 2, 'corrected_from' => 1], $result['billing']);
        $this->assertSame(['corrected_to' => 0, 'corrected_from' => 2], $result['shipping']);
        $this->assertSame(['corrected_to' => 1, 'corrected_from' => 0], $result['general']);
        $this->assertSame('shipping', $a->predicted_category);
    }

    public function test_top_learned_terms_are_ranked_per_category(): void
    {
        $this->reviewOn('2026-11-20', 'Warranty', 'Warranty warranty claim inspection', ['category' => 'shipping']);

        $terms = app(AccuracyReport::class)->topLearnedTerms('category');

        $this->assertSame(['shipping'], $terms->keys()->all());
        $this->assertContains('warranty', $terms['shipping']->pluck('term')->all());
        $this->assertSame(config('classifier.learning.weight'), $terms['shipping']->first()->learned_count);
    }
}
