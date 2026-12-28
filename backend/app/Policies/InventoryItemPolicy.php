<?php

namespace App\Policies;

use App\Models\InventoryItem;
use App\Models\User;

class InventoryItemPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('inventory.view');
    }

    public function view(User $user, InventoryItem $item): bool
    {
        return $user->can('inventory.view');
    }

    public function create(User $user): bool
    {
        return $user->can('inventory.create');
    }

    public function update(User $user, InventoryItem $item): bool
    {
        return $user->can('inventory.update');
    }

    public function delete(User $user, InventoryItem $item): bool
    {
        return $user->can('inventory.delete');
    }

    public function stockIn(User $user, InventoryItem $item): bool
    {
        return $user->can('inventory.stock_in');
    }

    public function stockOut(User $user, InventoryItem $item): bool
    {
        return $user->can('inventory.stock_out');
    }

    public function adjust(User $user, InventoryItem $item): bool
    {
        return $user->can('inventory.adjust');
    }
}
