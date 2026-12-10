<?php

namespace App\Policies;

use App\Models\Program;
use App\Models\Role;
use App\Models\User;

class ProgramPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isActive();
    }

    public function view(User $user, Program $program): bool
    {
        return $user->isActive();
    }

    public function create(User $user): bool
    {
        return $user->hasRole([Role::ADMIN, Role::DMO, Role::PEMDA]);
    }

    public function update(User $user, Program $program): bool
    {
        if ($user->hasRole([Role::ADMIN, Role::DMO, Role::PEMDA])) {
            return true;
        }

        return $user->stakeholder_id !== null && $user->stakeholder_id === $program->lead_id;
    }

    public function manageAllocations(User $user, Program $program): bool
    {
        return $user->hasRole([Role::ADMIN, Role::DMO, Role::PEMDA]);
    }

    public function submitProgress(User $user, Program $program): bool
    {
        if ($user->hasRole([Role::ADMIN, Role::DMO])) {
            return true;
        }

        if (! $user->stakeholder_id) {
            return false;
        }

        return $program->allocations()->where('stakeholder_id', $user->stakeholder_id)->exists()
            || $program->lead_id === $user->stakeholder_id;
    }

    public function validateProgress(User $user, Program $program): bool
    {
        return $user->hasRole([Role::ADMIN, Role::DMO]);
    }
}
