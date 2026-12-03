<?php

namespace Tests\Feature;

use App\Actions\ClassifyTicket;
use App\Models\Correction;
use App\Models\TermWeight;
use App\Models\Ticket;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class TicketFlowTest extends TestCase
{
    private function submit(string $subject, string $body)
    {
        return $this->actingAs($this->agent())->post('/tickets', ['subject' => $subject, 'body' => $body]);
    }

    public function test_a_confident_ticket_is_classified_and_routed_to_a_team(): void
    {
        $this->submit('Card declined', 'My payment was declined at checkout and my card was charged anyway')->assertRedirect();

        $ticket = Ticket::query()->firstOrFail();
        $this->assertSame(Ticket::ROUTED, $ticket->status);
        $this->assertSame('billing', $ticket->category);
        $this->assertSame('finance', $ticket->routed_team);
        $this->assertSame('local', $ticket->classifier);
        $this->assertSame($ticket->category, $ticket->predicted_category);
        $this->assertArrayHasKey('category', $ticket->explanation['dimensions']);
    }

    public function test_an_ambiguous_ticket_is_marked_needs_review_and_not_routed(): void
    {
        $this->submit('Order issue with payment page', 'The payment page shows an error when I try to change the address for my order.');

        $ticket = Ticket::query()->firstOrFail();
        $this->assertSame(Ticket::NEEDS_REVIEW, $ticket->status);
        $this->assertNull($ticket->routed_team);
        $this->assertNotEmpty($ticket->explanation['review_reasons']);
        $this->assertStringContainsString('below', $ticket->explanation['review_reasons'][0]);
    }

    public function test_the_ticket_page_shows_the_explanation_and_the_review_reasons(): void
    {
        $this->submit('Order issue with payment page', 'The payment page shows an error when I try to change the address for my order.');
        $ticket = Ticket::query()->firstOrFail();

        $this->actingAs($this->agent())->get("/tickets/{$ticket->id}")
            ->assertOk()
            ->assertSee('Not routed')
            ->assertSee('Why it was classified this way')
            ->assertSee('payment')
            ->assertSee('Abdallah Elhasany | عبدالله الحسني');
    }

    public function test_submitting_validates_the_input(): void
    {
        $this->actingAs($this->agent())->post('/tickets', ['subject' => '', 'body' => 'x'])
            ->assertSessionHasErrors(['subject', 'body']);

        $this->assertSame(0, Ticket::query()->count());
    }

    public function test_viewers_can_read_but_not_create_or_review(): void
    {
        $ticket = app(ClassifyTicket::class)->handle('Declined', 'My payment was declined at checkout');
        $viewer = $this->viewer();

        $this->actingAs($viewer)->get('/tickets')->assertOk();
        $this->actingAs($viewer)->get("/tickets/{$ticket->id}")->assertOk()->assertSee('can read tickets but not change');
        $this->actingAs($viewer)->post('/tickets', ['subject' => 'a', 'body' => 'a long enough body'])->assertForbidden();
        $this->actingAs($viewer)->get('/bulk')->assertForbidden();
        $this->actingAs($viewer)->patch("/tickets/{$ticket->id}/review", ['category' => 'general', 'priority' => 'low', 'team' => 'product'])->assertForbidden();
        $this->assertSame(0, Correction::query()->count());
    }

    public function test_an_agent_can_correct_a_ticket_and_the_model_learns(): void
    {
        $agent = $this->agent();
        $ticket = app(ClassifyTicket::class)->handle('Warranty claim', 'My warranty claim is still pending after the inspection');

        $this->actingAs($agent)->patch("/tickets/{$ticket->id}/review", ['category' => 'shipping', 'priority' => 'normal', 'team' => 'logistics'])
            ->assertRedirect("/tickets/{$ticket->id}")
            ->assertSessionHas('status', fn ($s) => str_contains($s, 'learned'));

        $fresh = $ticket->fresh();
        $this->assertSame(Ticket::REVIEWED, $fresh->status);
        $this->assertSame($agent->id, $fresh->reviewed_by);
        $this->assertSame('shipping', $fresh->category);
        $this->assertSame('logistics', $fresh->routed_team);

        $next = app(ClassifyTicket::class)->handle('Warranty question', 'Warranty claim status please');
        $this->assertSame('shipping', $next->category);
    }

    public function test_submitting_the_same_review_twice_is_idempotent(): void
    {
        $agent = $this->agent();
        $ticket = app(ClassifyTicket::class)->handle('Warranty claim', 'My warranty claim is still pending after the inspection');
        $payload = ['category' => 'shipping', 'priority' => 'normal', 'team' => 'logistics'];

        $this->actingAs($agent)->patch("/tickets/{$ticket->id}/review", $payload);
        $weights = TermWeight::query()->sum('learned_count');
        $this->actingAs($agent)->patch("/tickets/{$ticket->id}/review", $payload)->assertSessionHas('status', fn ($s) => str_contains($s, 'confirmed'));

        $this->assertSame($weights, TermWeight::query()->sum('learned_count'));
        $this->assertSame(Correction::query()->where('ticket_id', $ticket->id)->count(), Correction::query()->count());
    }

    public function test_review_rejects_labels_that_do_not_exist(): void
    {
        $ticket = app(ClassifyTicket::class)->handle('Declined', 'My payment was declined at checkout');

        $this->actingAs($this->agent())->patch("/tickets/{$ticket->id}/review", ['category' => 'nonsense', 'priority' => 'extreme', 'team' => 'nobody'])
            ->assertSessionHasErrors(['category', 'priority', 'team']);

        $this->assertSame(0, Correction::query()->count());
        $this->assertFalse($ticket->fresh()->isReviewed());
    }

    public function test_the_ticket_list_filters_by_status_and_category(): void
    {
        $classify = app(ClassifyTicket::class);
        $classify->handle('Declined card', 'My payment was declined at checkout');
        $classify->handle('Where is it', 'Where is my package, tracking shows nothing');

        $this->actingAs($this->agent())->get('/tickets?category=shipping')->assertSee('Where is it')->assertDontSee('Declined card');
        $this->actingAs($this->agent())->get('/tickets?status=reviewed')->assertDontSee('Where is it')->assertSee('No tickets yet');
        $this->actingAs($this->agent())->get('/tickets?status=bogus')->assertSessionHasErrors('status');
    }

    public function test_a_failing_http_classifier_shows_an_error_and_stores_nothing(): void
    {
        config(['classifier.driver' => 'http', 'classifier.http.api_key' => 'k', 'classifier.http.base_url' => 'https://llm.test/v1']);
        Http::fake(['llm.test/*' => Http::response('nope', 503)]);

        $this->actingAs($this->agent())->post('/tickets', ['subject' => 'Hello', 'body' => 'Some ticket text here'])
            ->assertSessionHasErrors('body');

        $this->assertSame(0, Ticket::query()->count());
    }

    public function test_unknown_pages_render_the_themed_404(): void
    {
        $this->actingAs($this->agent())->get('/tickets/99999')->assertNotFound()->assertSee('Not found')->assertSee('Abdallah Elhasany | عبدالله الحسني');
    }
}
