<?php

namespace App\Http\Requests\Concerns;

use App\Support\PhoneNumber;

/** A mobile or landline, tidied before it is checked. */
trait NormalizesPhone
{
    protected function normalizePhone(string $field): void
    {
        if (is_string($this->input($field))) {
            $this->merge([$field => PhoneNumber::normalize($this->input($field))]);
        }
    }

    protected function phoneRules(): array
    {
        return ['nullable', 'string', 'regex:'.PhoneNumber::PATTERN];
    }
}
