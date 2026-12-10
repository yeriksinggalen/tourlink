<?php

namespace App\Policies;

use App\Models\Role;
use App\Models\Stakeholder;
use App\Models\User;

class StakeholderPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isActive();
    }

    public function view(User $user, Stakeholder $stakeholder): bool
    {
        return $user->isActive();
    }

    public function create(User $user): bool
    {
        return $user->hasRole([Role::ADMIN, Role::DMO, Role::PEMDA]);
    }

    public function update(User $user, Stakeholder $stakeholder): bool
    {
        if ($user->hasRole([Role::ADMIN, Role::DMO])) {
            return true;
        }

        return $user->stakeholder_id !== null && $user->stakeholder_id === $stakeholder->id;
    }

    public function verify(User $user, Stakeholder $stakeholder): bool
    {
        return $user->hasRole([Role::ADMIN, Role::DMO]);
    }

    public function delete(User $user, Stakeholder $stakeholder): bool
    {
        return $user->isAdmin();
    }
}
