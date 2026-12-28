<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\DB;

class CustomerService
{
    public function save(Customer $customer, array $data): Customer
    {
        abort_if($customer->exists && ! $customer->is_active, 409, 'Reactivate this customer before making changes.');

        $customer->fill($data);
        $this->rejectDuplicate($customer);

        try {
            DB::transaction(fn () => $customer->save());
        } catch (UniqueConstraintViolationException $exception) {
            // Another request saved the same number between the check and the insert.
            $this->rejectDuplicate($customer);

            throw $exception;
        }

        return $customer;
    }

    public function setActive(Customer $customer, bool $active, User $by): Customer
    {
        $customer->forceFill([
            'is_active' => $active,
            'deactivated_at' => $active ? null : now(),
            'deactivated_by' => $active ? null : $by->id,
        ])->save();

        return $customer;
    }

    private function rejectDuplicate(Customer $customer): void
    {
        $existing = Customer::query()
            ->where('mobile_number', $customer->mobile_number)
            ->when($customer->id, fn ($query, $id) => $query->whereKeyNot($id))
            ->first();

        if (! $existing) {
            return;
        }

        $message = 'A customer with this mobile number already exists.';

        throw new HttpResponseException(response()->json([
            'message' => $message,
            'errors' => ['mobile_number' => [$message]],
            'existing_customer' => ['id' => $existing->id, 'name' => $existing->name, 'is_active' => $existing->is_active],
        ], 409));
    }
}
