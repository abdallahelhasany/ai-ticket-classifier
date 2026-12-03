<?php

namespace Database\Seeders;

use App\Actions\ClassifyTicket;
use App\Actions\ReviewTicket;
use App\Models\ClassificationRule;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class DatabaseSeeder extends Seeder
{
    public function run(ClassifyTicket $classify, ReviewTicket $review): void
    {
        $this->call(ReferenceSeeder::class);

        // Demo accounts. The password is for the local demo only.
        User::query()->updateOrCreate(['email' => 'admin@example.test'], ['name' => 'Abdallah Elhasany', 'role' => 'admin', 'password' => 'password']);
        $agent = User::query()->updateOrCreate(['email' => 'agent@example.test'], ['name' => 'Mona Agent', 'role' => 'agent', 'password' => 'password']);
        User::query()->updateOrCreate(['email' => 'viewer@example.test'], ['name' => 'Omar Viewer', 'role' => 'viewer', 'password' => 'password']);

        ClassificationRule::query()->updateOrCreate(['name' => 'Refunds go to Billing'], [
            'match_type' => 'keyword', 'pattern' => 'refund', 'category' => 'billing', 'team' => 'finance', 'position' => 10,
        ]);
        ClassificationRule::query()->updateOrCreate(['name' => 'Outages are urgent'], [
            'match_type' => 'keyword', 'pattern' => 'outage', 'priority' => 'urgent', 'position' => 20,
        ]);

        // History: classify each ticket on its day with the model as it was then, and let an agent
        // review it a few hours later, so the learning curve is real rather than painted.
        $today = Carbon::now()->startOfDay();

        foreach (require database_path('data/demo_history.php') as $i => [$daysAgo, $subject, $body, $category, $priority, $team]) {
            Carbon::setTestNow($today->copy()->subDays($daysAgo)->setTime(9, 0)->addMinutes($i * 11));
            $ticket = $classify->handle($subject, $body, null, 'manual');

            Carbon::setTestNow(Carbon::now()->addHours(3));
            $review->handle($ticket, compact('category', 'priority', 'team'), $agent);
        }
        Carbon::setTestNow();

        // Fresh tickets for the demo: two classified confidently, two that need a person.
        $classify->handle('Charged twice for my annual plan', 'The card was charged twice for the annual plan and I need the extra payment sent back.', 'dana@client.example');
        $classify->handle('Where is my parcel?', 'My parcel has not arrived and the tracking has not changed for days.', 'yousef@client.example');
        $classify->handle('Order issue with payment page', 'The payment page shows an error when I try to change the address for my order.', 'noor@client.example');
        $classify->handle('Problem with my login and invoice', 'I cannot see my invoice because the login page rejects me.', 'lina@client.example');

    }
}
