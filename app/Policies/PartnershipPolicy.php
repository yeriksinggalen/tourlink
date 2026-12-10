<?php

namespace App\Policies;

use App\Models\Partnership;
use App\Models\Role;
use App\Models\User;

class PartnershipPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isActive();
    }

    public function view(User $user, Partnership $partnership): bool
    {
        return $user->isActive();
    }

    public function create(User $user): bool
    {
        return $user->isActive() && ($user->stakeholder_id !== null || $user->hasRole([Role::ADMIN, Role::DMO, Role::PEMDA]));
    }

    public function update(User $user, Partnership $partnership): bool
    {
        if ($user->hasRole([Role::ADMIN, Role::DMO])) {
            return true;
        }

        return $user->stakeholder_id === $partnership->proposer_id
            && in_array($partnership->status, [Partnership::STATUS_DRAFT, Partnership::STATUS_REVISION_REQUESTED], true);
    }

    public function verify(User $user, Partnership $partnership): bool
    {
        return $user->hasRole([Role::ADMIN, Role::DMO]);
    }

    public function approveParty(User $user, Partnership $partnership): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if (! $user->stakeholder_id) {
            return false;
        }

        return $partnership->parties()->where('stakeholder_id', $user->stakeholder_id)->exists();
    }

    public function renew(User $user, Partnership $partnership): bool
    {
        if ($user->hasRole([Role::ADMIN, Role::DMO])) {
            return true;
        }

        return $user->stakeholder_id === $partnership->proposer_id;
    }
}
