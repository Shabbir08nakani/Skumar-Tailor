<?php

namespace Tests\Concerns;

use App\Models\User;
use Database\Seeders\RolePermissionSeeder;

trait ActsAsRole
{
    protected function setUpActsAsRole(): void
    {
        $this->seed(RolePermissionSeeder::class);
    }

    /** A browser request from the app, with the password recently entered. */
    protected function withConfirmedPassword(): void
    {
        $this->withHeader('Referer', 'http://127.0.0.1:5173')
            ->withSession(['auth.password_confirmed_at' => time()]);
    }

    protected function actingAsRole(string $role): User
    {
        $user = User::factory()->create();
        $user->assignRole($role);
        $this->actingAs($user);
        $this->withConfirmedPassword();

        return $user;
    }
}
