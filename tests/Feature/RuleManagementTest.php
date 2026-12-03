<?php

namespace Tests\Feature;

use App\Actions\ClassifyTicket;
use App\Models\ClassificationRule;
use Tests\TestCase;

class RuleManagementTest extends TestCase
{
    private function payload(array $overrides = []): array
    {
        return ['name' => 'Refunds', 'match_type' => 'keyword', 'pattern' => 'refund', 'category' => 'billing', 'team' => 'finance', 'position' => 1, 'active' => 1, ...$overrides];
    }

    public function test_only_admins_can_see_or_change_rules(): void
    {
        $rule = ClassificationRule::query()->create($this->payload());

        foreach ([$this->agent(), $this->viewer()] as $user) {
            $this->actingAs($user)->get('/rules')->assertForbidden();
            $this->actingAs($user)->post('/rules', $this->payload())->assertForbidden();
            $this->actingAs($user)->put("/rules/{$rule->id}", $this->payload(['name' => 'Changed']))->assertForbidden();
            $this->actingAs($user)->delete("/rules/{$rule->id}")->assertForbidden();
        }

        $this->assertSame('Refunds', $rule->fresh()->name);
    }

    public function test_an_admin_can_create_update_and_delete_a_rule(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post('/rules', $this->payload())->assertRedirect('/rules');
        $rule = ClassificationRule::query()->firstOrFail();
        $this->assertTrue($rule->active);

        $this->actingAs($admin)->put("/rules/{$rule->id}", $this->payload(['name' => 'Money back', 'active' => 0, 'priority' => 'high']))->assertRedirect('/rules');
        $this->assertSame('Money back', $rule->fresh()->name);
        $this->assertFalse($rule->fresh()->active);
        $this->assertSame('high', $rule->fresh()->priority);

        $this->actingAs($admin)->get('/rules')->assertOk()->assertSee('Money back');
        $this->actingAs($admin)->delete("/rules/{$rule->id}")->assertRedirect('/rules');
        $this->assertSame(0, ClassificationRule::query()->count());
    }

    public function test_a_rule_must_force_something_and_use_real_labels(): void
    {
        $this->actingAs($this->admin())->post('/rules', $this->payload(['category' => '', 'team' => '', 'priority' => '']))->assertSessionHasErrors('category');
        $this->actingAs($this->admin())->post('/rules', $this->payload(['category' => 'nope', 'priority' => 'extreme']))->assertSessionHasErrors(['category', 'priority']);
        $this->assertSame(0, ClassificationRule::query()->count());
    }

    public function test_an_invalid_regex_is_rejected(): void
    {
        $this->actingAs($this->admin())->post('/rules', $this->payload(['match_type' => 'regex', 'pattern' => '(unclosed']))->assertSessionHasErrors('pattern');

        $this->actingAs($this->admin())->post('/rules', $this->payload(['match_type' => 'regex', 'pattern' => 'order\s+\d+/x']))->assertRedirect('/rules');
        $this->assertSame(1, ClassificationRule::query()->count());
    }

    public function test_a_new_rule_changes_the_next_classification(): void
    {
        $this->actingAs($this->admin())->post('/rules', $this->payload(['pattern' => 'warranty', 'category' => 'general', 'team' => 'customer_success']));

        $ticket = app(ClassifyTicket::class)->handle('Warranty', 'Warranty terms for the desk');

        $this->assertSame('general', $ticket->category);
        $this->assertSame('rule', $ticket->explanation['dimensions']['category']['source']);
    }
}
