<?php

namespace App\Policies;

use App\Models\Assessment;
use App\Models\Role;
use App\Models\User;

class AssessmentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isActive();
    }

    public function view(User $user, Assessment $assessment): bool
    {
        return $user->isActive();
    }

    public function create(User $user): bool
    {
        return $user->isActive();
    }

    public function update(User $user, Assessment $assessment): bool
    {
        if ($user->hasRole([Role::ADMIN, Role::DMO, Role::PEMDA])) {
            return true;
        }

        return $user->stakeholder_id !== null && $user->stakeholder_id === $assessment->stakeholder_id;
    }

    public function verify(User $user, Assessment $assessment): bool
    {
        return $user->hasRole([Role::ADMIN, Role::DMO, Role::PEMDA]);
    }
}
