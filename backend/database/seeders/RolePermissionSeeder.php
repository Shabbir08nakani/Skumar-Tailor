<?php

namespace Database\Seeders;

use App\Support\Permissions;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    /**
     * Safe to run again: it never removes changes made to staff roles.
     */
    public function run(): void
    {
        $registrar = app(PermissionRegistrar::class);
        $registrar->forgetCachedPermissions();

        $all = [...Permissions::ASSIGNABLE, ...Permissions::RESERVED];
        $new = [];

        foreach ($all as $name) {
            if (Permission::findOrCreate($name, 'web')->wasRecentlyCreated) {
                $new[] = $name;
            }
        }

        $registrar->forgetCachedPermissions();

        Role::findOrCreate(Permissions::SUPER_ADMIN, 'web')->syncPermissions($all);

        $staff = Role::findOrCreate(Permissions::STAFF, 'web');
        $staff->givePermissionTo(array_intersect(Permissions::STAFF_DEFAULTS, $new));

        $registrar->forgetCachedPermissions();
    }
}
