<?php

namespace App\Services;

use App\Models\Customer;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\DB;

class CustomerService
{
    public function save(Customer $customer, array $data): Customer
    {
        if ($customer->exists) {
            $customer->assertActive('Reactivate this customer before making changes.');
        }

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

    /** A number belongs to one customer, whether it is their main or alternate mobile. */
    private function rejectDuplicate(Customer $customer): void
    {
        // Only numbers being changed, so an older record that shares one can still be edited.
        foreach (['mobile_number', 'alternate_mobile_number'] as $field) {
            if (! $customer->isDirty($field) || blank($customer->$field)) {
                continue;
            }

            $existing = Customer::query()
                ->usingNumber($customer->$field)
                ->when($customer->id, fn ($query, $id) => $query->whereKeyNot($id))
                ->first();

            if (! $existing) {
                continue;
            }

            $message = 'A customer with this mobile number already exists.';

            throw new HttpResponseException(response()->json([
                'message' => $message,
                'errors' => [$field => [$message]],
                'existing_customer' => ['id' => $existing->id, 'name' => $existing->name, 'is_active' => $existing->is_active],
            ], 409));
        }
    }
}
