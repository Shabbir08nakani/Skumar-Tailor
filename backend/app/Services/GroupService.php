<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Group;

class GroupService
{
    public function save(Group $group, array $data): Group
    {
        if ($group->exists) {
            $group->assertActive('Reactivate this group before making changes.');
        }

        $group->fill($data)->save();

        return $group;
    }

    public function attach(Group $group, Customer $customer): void
    {
        $group->assertActive('Reactivate this group before changing its members.');
        $customer->assertActive('Reactivate this customer before adding them to a group.');

        // The unique index on the pivot makes this safe when two admins add at once.
        $changes = $group->customers()->syncWithoutDetaching([$customer->id]);

        abort_if($changes['attached'] === [], 409, 'This customer is already in the group.');
    }

    public function detach(Group $group, Customer $customer): void
    {
        $group->assertActive('Reactivate this group before changing its members.');

        abort_if($group->customers()->detach($customer->id) === 0, 404, 'This customer is not in the group.');
    }
}
