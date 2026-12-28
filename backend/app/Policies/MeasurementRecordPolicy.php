<?php

namespace App\Policies;

use App\Models\MeasurementRecord;
use App\Models\User;

/** Measurements show who the customer is, so viewing customers is needed as well. */
class MeasurementRecordPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('measurements.view') && $user->can('customers.view');
    }

    public function view(User $user, MeasurementRecord $record): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user) && $user->can('measurements.create');
    }

    public function update(User $user, MeasurementRecord $record): bool
    {
        return $this->viewAny($user) && $user->can('measurements.update');
    }
}
