<?php

namespace Database\Seeders;

use App\Classification\ModelTrainer;
use App\Models\Category;
use App\Models\Team;
use Illuminate\Database\Seeder;

/** Categories, teams and the seeded model weights. Safe to run more than once. */
class ReferenceSeeder extends Seeder
{
    public function run(ModelTrainer $trainer): void
    {
        $teams = [
            'finance' => 'Finance',
            'support_engineering' => 'Support Engineering',
            'customer_success' => 'Customer Success',
            'logistics' => 'Logistics',
            'product' => 'Product',
        ];
        foreach ($teams as $slug => $name) {
            Team::query()->updateOrCreate(['slug' => $slug], ['name' => $name]);
        }

        $categories = [
            'billing' => ['Billing', 'Charges, invoices, refunds and payment methods'],
            'technical' => ['Technical', 'Errors, outages, performance and integrations'],
            'account' => ['Account', 'Login, profile, permissions and data requests'],
            'shipping' => ['Shipping', 'Delivery, tracking, damage and returns in transit'],
            'feature_request' => ['Feature request', 'Ideas and requests for new behaviour'],
            'general' => ['General', 'Questions, feedback and everything else'],
        ];
        foreach ($categories as $slug => [$name, $description]) {
            Category::query()->updateOrCreate(['slug' => $slug], ['name' => $name, 'description' => $description]);
        }

        $trainer->seed(require database_path('data/training_corpus.php'));
    }
}
