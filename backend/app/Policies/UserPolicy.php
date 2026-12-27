<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->can('admins.view');
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, User $model): bool
    {
        return $user->can('admins.view');
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->can('admins.create');
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, User $model): bool
    {
        return $user->can('admins.update');
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, User $model): bool
    {
        return $user->can('admins.deactivate') && ! $model->isSuperAdmin();
    }

    public function activate(User $user, User $model): bool
    {
        return $user->can('admins.activate');
    }

    public function deactivate(User $user, User $model): bool
    {
        if (! $user->can('admins.deactivate')) {
            return false;
        }

        if ($model->is($user)) {
            return false;
        }

        if (! $model->isSuperAdmin()) {
            return true;
        }

        $activeSuperAdmins = User::role('Super Admin')
            ->where('is_active', true)
            ->count();

        return $activeSuperAdmins > 1;
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, User $model): bool
    {
        return false;
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, User $model): bool
    {
        return false;
    }
}
