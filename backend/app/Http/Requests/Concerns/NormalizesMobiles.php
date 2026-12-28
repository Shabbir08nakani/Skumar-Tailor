<?php

namespace App\Http\Requests\Concerns;

use App\Support\MobileNumber;

/** One rule for every phone field. Call normalizeMobiles() from prepareForValidation(). */
trait NormalizesMobiles
{
    protected function normalizeMobiles(string ...$fields): void
    {
        foreach ($fields as $field) {
            if (is_string($this->input($field))) {
                $this->merge([$field => MobileNumber::normalize($this->input($field))]);
            }
        }
    }

    protected function mobileRule(): string
    {
        return 'regex:'.MobileNumber::PATTERN;
    }

    protected function mobileMessages(string ...$fields): array
    {
        return collect($fields)
            ->mapWithKeys(fn (string $field) => ["$field.regex" => 'Enter a valid 10-digit Indian mobile number.'])
            ->all();
    }
}
