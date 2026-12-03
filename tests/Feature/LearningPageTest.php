<?php

namespace Tests\Feature;

use App\Actions\ClassifyTicket;
use App\Actions\ReviewTicket;
use Tests\TestCase;

class LearningPageTest extends TestCase
{
    public function test_the_empty_state_is_honest(): void
    {
        $this->actingAs($this->viewer())->get('/learning')
            ->assertOk()
            ->assertSee('No tickets have been reviewed yet')
            ->assertSee('Nothing learned yet')
            ->assertSee('n/a');
    }

    public function test_it_shows_accuracy_corrections_and_learned_terms(): void
    {
        $agent = $this->agent();
        $classify = app(ClassifyTicket::class);
        $review = app(ReviewTicket::class);

        $ok = $classify->handle('Declined', 'My payment was declined at checkout');
        $review->handle($ok, ['category' => $ok->category, 'priority' => $ok->priority, 'team' => $ok->team], $agent);

        $bad = $classify->handle('Warranty claim', 'My warranty claim is still pending after the inspection');
        $review->handle($bad, ['category' => 'shipping', 'priority' => $bad->priority, 'team' => 'logistics'], $agent);

        $this->actingAs($agent)->get('/learning')
            ->assertOk()
            ->assertSee('50%')
            ->assertSee('1 of 2 reviewed')
            ->assertSee('warranty')
            ->assertSee('+3')
            ->assertSee('<svg', false)
            ->assertSee('Warranty claim');
    }
}
