<?php

namespace App\Policies;

use App\Models\Policy;
use App\Models\Role;
use App\Models\User;

class PolicyGovernancePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isActive();
    }

    public function view(User $user, Policy $policy): bool
    {
        return $user->isActive();
    }

    public function create(User $user): bool
    {
        return $user->hasRole([Role::ADMIN, Role::PEMDA]);
    }

    public function update(User $user, Policy $policy): bool
    {
        return $user->hasRole([Role::ADMIN, Role::PEMDA, Role::DMO]);
    }

    public function delete(User $user, Policy $policy): bool
    {
        return $user->hasRole([Role::ADMIN, Role::PEMDA]);
    }
}
