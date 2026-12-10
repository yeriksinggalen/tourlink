<?php

namespace App\Policies;

use App\Models\Risk;
use App\Models\Role;
use App\Models\User;

class RiskPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isActive();
    }

    public function create(User $user): bool
    {
        return $user->isActive();
    }

    public function update(User $user, Risk $risk): bool
    {
        if ($user->hasRole([Role::ADMIN, Role::DMO, Role::PEMDA])) {
            return true;
        }

        return $user->stakeholder_id !== null && $user->stakeholder_id === $risk->owner_id;
    }
}
