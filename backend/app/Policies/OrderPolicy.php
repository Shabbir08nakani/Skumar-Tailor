<?php

namespace App\Policies;

use App\Models\Order;
use App\Models\User;

/** Orders show who the customer is, so viewing customers is needed as well. */
class OrderPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('orders.view') && $user->can('customers.view');
    }

    public function view(User $user, Order $order): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user) && $user->can('orders.create');
    }

    /** Edit, take payments, complete and deliver. */
    public function update(User $user, Order $order): bool
    {
        return $this->viewAny($user) && $user->can('orders.update');
    }

    public function cancel(User $user, Order $order): bool
    {
        return $this->viewAny($user) && $user->can('orders.cancel');
    }

    public function void(User $user, Order $order): bool
    {
        return $this->viewAny($user) && $user->can('orders.void');
    }
}
