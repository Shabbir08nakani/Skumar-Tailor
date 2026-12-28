<?php

namespace App\Http\Requests;

use App\Models\MeasurementRecord;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

/** Shape of a record. Each value is checked against its field by MeasurementService. */
class MeasurementRequest extends FormRequest
{
    public function authorize(): bool
    {
        $record = $this->route('measurement');

        return $record ? Gate::allows('update', $record) : Gate::allows('create', MeasurementRecord::class);
    }

    public function rules(): array
    {
        // The shop's date, which is ahead of UTC.
        $today = now('Asia/Kolkata')->toDateString();

        return [
            'measured_on' => ['required', 'date_format:Y-m-d', "before_or_equal:$today"],
            'title' => ['nullable', 'string', 'max:80'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'values' => ['present', 'array', 'max:200'],
            'values.*' => ['nullable', function (string $attribute, mixed $value, Closure $fail): void {
                if ((! is_string($value) && ! is_int($value) && ! is_float($value)) || mb_strlen((string) $value) > 255) {
                    $fail('Enter a number or up to 255 characters.');
                }
            }],
            'confirm_used' => ['sometimes', 'boolean'],
        ];
    }
}
