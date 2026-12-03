<?php

namespace Tests;

use App\Models\User;
use Database\Seeders\ReferenceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed(ReferenceSeeder::class);
    }

    protected function agent(): User
    {
        return User::factory()->create(['role' => 'agent']);
    }

    protected function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    protected function viewer(): User
    {
        return User::factory()->create(['role' => 'viewer']);
    }
}
