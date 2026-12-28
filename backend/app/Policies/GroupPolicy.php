<?php

namespace App\Policies;

use App\Models\Group;
use App\Models\User;

class GroupPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('groups.view');
    }

    public function view(User $user, Group $group): bool
    {
        return $user->can('groups.view');
    }

    public function create(User $user): bool
    {
        return $user->can('groups.create');
    }

    public function update(User $user, Group $group): bool
    {
        return $user->can('groups.update');
    }

    /** Deactivate and reactivate. */
    public function delete(User $user, Group $group): bool
    {
        return $user->can('groups.delete');
    }

    public function attach(User $user, Group $group): bool
    {
        return $user->can('groups.attach');
    }

    public function detach(User $user, Group $group): bool
    {
        return $user->can('groups.detach');
    }
}
