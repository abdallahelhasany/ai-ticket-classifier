<?php

namespace Tests\Feature;

use App\Actions\ClassifyTicket;
use App\Actions\ReviewTicket;
use App\Models\Correction;
use App\Models\LabelStat;
use App\Models\TermWeight;
use App\Models\Ticket;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Tests\TestCase;

class CommandAndSeedTest extends TestCase
{
    public function test_the_seed_command_rebuilds_the_model(): void
    {
        LabelStat::query()->delete();

        $this->artisan('classifier:seed')->expectsOutputToContain('60 seed tickets')->assertSuccessful();

        $this->assertSame(60, LabelStat::query()->where('dimension', 'category')->sum('docs'));
    }

    public function test_the_seed_command_refuses_to_discard_corrections_without_force(): void
    {
        $ticket = app(ClassifyTicket::class)->handle('Warranty', 'Warranty claim pending');
        app(ReviewTicket::class)->handle($ticket, ['category' => 'shipping', 'priority' => 'low', 'team' => 'logistics'], User::factory()->create());

        $corrections = Correction::query()->count();
        $this->assertGreaterThan(0, $corrections);

        $this->artisan('classifier:seed')->assertFailed();
        $this->assertSame($corrections, Correction::query()->count());

        $this->artisan('classifier:seed --force')->assertSuccessful();
        $this->assertSame(0, (int) TermWeight::query()->sum('learned_count'));
    }

    public function test_the_demo_seeder_builds_a_real_learning_history(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(4, Ticket::query()->where('status', '!=', Ticket::REVIEWED)->count());
        $this->assertSame(2, Ticket::query()->where('status', Ticket::NEEDS_REVIEW)->count());
        $this->assertGreaterThan(10, Correction::query()->count());

        $reviewed = Ticket::query()->whereNotNull('reviewed_at')->orderBy('reviewed_at')->with('corrections')->get();
        $this->assertGreaterThan(20, $reviewed->count());

        $half = intdiv($reviewed->count(), 2);
        $wrongCategories = fn ($tickets) => $tickets->filter(fn (Ticket $t) => $t->corrections->contains('dimension', 'category'))->count();

        $this->assertGreaterThan(
            $wrongCategories($reviewed->slice($half)),
            $wrongCategories($reviewed->take($half)),
            'Category mistakes should become rarer as corrections are learned.'
        );
    }
}
