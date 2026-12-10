<?php

namespace App\Policies;

use App\Models\ActionItem;
use App\Models\Decision;
use App\Models\Role;
use App\Models\User;

class DecisionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isActive();
    }

    public function create(User $user): bool
    {
        return $user->hasRole([Role::ADMIN, Role::DMO, Role::PEMDA]);
    }

    public function updateActionItem(User $user, ActionItem $actionItem): bool
    {
        if ($user->hasRole([Role::ADMIN, Role::DMO, Role::PEMDA])) {
            return true;
        }

        return $user->stakeholder_id !== null && $user->stakeholder_id === $actionItem->owner_id;
    }
}
