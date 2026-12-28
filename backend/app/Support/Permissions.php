<?php

namespace App\Support;

/** Every permission in one place. Add new modules here; the seeder picks them up. */
final class Permissions
{
    public const SUPER_ADMIN = 'Super Admin';

    public const STAFF = 'Staff';

    /** Can be given to staff roles by a Super Admin. */
    public const ASSIGNABLE = [
        'dashboard.view',
        'customers.view',
        'customers.create',
        'customers.update',
        'customers.delete',
        'groups.view',
        'groups.create',
        'groups.update',
        'groups.delete',
        'groups.attach',
        'groups.detach',
        'measurements.view',
        'measurements.create',
        'measurements.update',
        'orders.view',
        'orders.create',
        'orders.update',
        'orders.cancel',
        'orders.void',
        'inventory.view',
        'inventory.create',
        'inventory.update',
        'inventory.delete',
        'inventory.stock_in',
        'inventory.stock_out',
        'inventory.adjust',
    ];

    /** Held by Super Admin only, so staff can never raise their own access. */
    public const RESERVED = [
        'admins.view',
        'admins.create',
        'admins.update',
        'admins.activate',
        'admins.deactivate',
        'measurement_fields.manage',
        'settings.manage',
    ];

    public const STAFF_DEFAULTS = [
        'dashboard.view',
        'customers.view',
        'customers.create',
        'customers.update',
        'groups.view',
        'groups.attach',
        'groups.detach',
        'measurements.view',
        'measurements.create',
        'measurements.update',
        'orders.view',
        'orders.create',
        'orders.update',
        'inventory.view',
        'inventory.stock_in',
        'inventory.stock_out',
    ];
}
