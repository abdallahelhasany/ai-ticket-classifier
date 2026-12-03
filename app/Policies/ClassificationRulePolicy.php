<?php

namespace App\Policies;

use App\Models\ClassificationRule;
use App\Models\User;

class ClassificationRulePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, ClassificationRule $rule): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, ClassificationRule $rule): bool
    {
        return $user->isAdmin();
    }
}
