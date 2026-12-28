<?php

namespace App\Http\Requests\Concerns;

use App\Models\Payment;
use Illuminate\Validation\Rule;

trait ValidatesPayments
{
    /** Rules for an amount and how it was handed over. $prefix is "advance." for nested input. */
    protected function paymentRules(string $prefix = '', string $presence = 'required'): array
    {
        return [
            "{$prefix}amount" => [$presence, 'numeric', 'decimal:0,2', 'gt:0', 'max:9999999999'],
            "{$prefix}method" => ["required_with:{$prefix}amount", Rule::in(Payment::METHODS)],
            "{$prefix}note" => ['nullable', 'string', 'max:500'],
        ];
    }
}
