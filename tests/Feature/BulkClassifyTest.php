<?php

namespace Tests\Feature;

use App\Models\Ticket;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class BulkClassifyTest extends TestCase
{
    private function csv(string $content): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('tickets.csv', $content);
    }

    public function test_pasted_lines_become_one_classified_ticket_each(): void
    {
        $pasted = "My payment was declined at checkout\n\nWhere is my package, tracking shows nothing\r\nThe app crashes with an error on the dashboard\n";

        $this->actingAs($this->agent())->post('/bulk', ['pasted' => $pasted])->assertOk()->assertSee('3 classified');

        $this->assertSame(3, Ticket::query()->count());
        $this->assertEquals(['billing', 'shipping', 'technical'], Ticket::query()->orderBy('id')->pluck('category')->all());
        $this->assertSame(['bulk'], Ticket::query()->pluck('source')->unique()->all());
    }

    public function test_a_csv_with_a_header_uses_subject_body_and_requester(): void
    {
        $csv = "subject,body,requester\n\"Card declined\",\"My payment was declined, at checkout\",a@client.test\n\"Parcel\",\"Where is my package, tracking shows nothing\",\n";

        $this->actingAs($this->agent())->post('/bulk', ['file' => $this->csv($csv)])->assertOk();

        $first = Ticket::query()->orderBy('id')->first();
        $this->assertSame('Card declined', $first->subject);
        $this->assertSame('My payment was declined, at checkout', $first->body);
        $this->assertSame('a@client.test', $first->requester);
        $this->assertSame(2, Ticket::query()->count());
    }

    public function test_a_csv_without_a_header_uses_the_first_column_and_a_bom_is_ignored(): void
    {
        $csv = "\xEF\xBB\xBFMy payment was declined at checkout\nWhere is my package tracking shows nothing\n";

        $this->actingAs($this->agent())->post('/bulk', ['file' => $this->csv($csv)])->assertOk();

        $this->assertSame(2, Ticket::query()->count());
        $this->assertSame('My payment was declined at checkout', Ticket::query()->orderBy('id')->value('body'));
    }

    public function test_csv_rows_without_text_are_reported_and_skipped(): void
    {
        $csv = "subject,body,requester\n,,someone@client.test\n\"Declined\",\"My payment was declined at checkout\",\n";

        $this->actingAs($this->agent())->post('/bulk', ['file' => $this->csv($csv)])->assertOk()->assertSee('Line 2 skipped');

        $this->assertSame(1, Ticket::query()->count());
    }

    public function test_empty_input_is_a_validation_error(): void
    {
        $this->actingAs($this->agent())->post('/bulk', ['pasted' => "   \n"])->assertSessionHasErrors('pasted');
    }

    public function test_a_run_over_the_limit_is_refused_and_creates_nothing(): void
    {
        config(['classifier.bulk_limit' => 3]);

        $this->actingAs($this->agent())->post('/bulk', ['pasted' => "a ticket\nb ticket\nc ticket\nd ticket"])->assertSee('limited to 3');

        $this->assertSame(0, Ticket::query()->count());
    }

    public function test_bulk_marks_low_confidence_rows_for_review(): void
    {
        $this->actingAs($this->agent())->post('/bulk', ['pasted' => "Following up on what we discussed with your colleague on Tuesday.\nMy payment was declined at checkout"]);

        $this->assertSame(1, Ticket::query()->where('status', Ticket::NEEDS_REVIEW)->count());
        $this->assertSame(1, Ticket::query()->where('status', Ticket::ROUTED)->count());
    }

    public function test_a_failing_classifier_is_reported_per_row(): void
    {
        config(['classifier.driver' => 'http', 'classifier.http.api_key' => null]);

        $this->actingAs($this->agent())->post('/bulk', ['pasted' => "one\ntwo"])->assertOk()->assertSee('Line 1 failed')->assertSee('CLASSIFIER_HTTP_API_KEY');

        $this->assertSame(0, Ticket::query()->count());
    }
}
