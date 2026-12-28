<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\MeasurementField;
use App\Models\MeasurementRecord;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MeasurementService
{
    private const NUMBER_RULES = [
        'decimal' => '/^\d{1,4}(\.\d{1,2})?$/',
        'integer' => '/^\d{1,4}$/',
    ];

    public function create(Customer $customer, array $data): MeasurementRecord
    {
        $customer->assertActive('Reactivate this customer before adding measurements.');
        $values = $this->validValues($data['values'], collect());

        return DB::transaction(function () use ($customer, $data, $values): MeasurementRecord {
            $record = new MeasurementRecord([
                'title' => $data['title'] ?? null,
                'measured_on' => $data['measured_on'],
                'notes' => $data['notes'] ?? null,
            ]);
            $record->customer()->associate($customer)->save();
            $this->writeValues($record, $values);

            return $record;
        });
    }

    /** Saves the change and keeps what the record looked like before it. */
    public function update(MeasurementRecord $record, array $data, bool $confirmedUsed, User $by): MeasurementRecord
    {
        $record->customer->assertActive('Reactivate this customer before changing measurements.');

        return DB::transaction(function () use ($record, $data, $confirmedUsed, $by): MeasurementRecord {
            // Locked so two admins cannot both save over the same previous version.
            $record = MeasurementRecord::query()->lockForUpdate()->findOrFail($record->id);

            abort_if(
                $record->used_at && ! $confirmedUsed,
                409,
                'This measurement is used in an order. Confirm that you want to edit it.'
            );

            $before = $record->snapshot();
            $values = $this->validValues($data['values'], $record->values()->pluck('value', 'measurement_field_id'));

            $record->fill([
                'title' => $data['title'] ?? null,
                'measured_on' => $data['measured_on'],
                'notes' => $data['notes'] ?? null,
            ]);
            $record->values()->delete();
            $this->writeValues($record, $values);

            if ($record->snapshot() === $before) {
                return $record;
            }

            $record->versions()->create(['snapshot' => $before, 'changed_by' => $by->id]);
            $record->updated_by = $by->id;
            $record->updated_at = now();
            $record->save();

            return $record;
        });
    }

    /**
     * Checks each value against its field. Blank values are dropped.
     *
     * @param  Collection<int, string>  $existing  values the record already has, by field id
     * @return array<int, string>
     */
    private function validValues(array $input, Collection $existing): array
    {
        $fields = MeasurementField::all()->keyBy('id');
        $values = [];
        $errors = [];

        foreach ($input as $id => $raw) {
            $value = trim((string) $raw);

            if ($value === '') {
                continue;
            }

            $field = $fields->get($id);
            $key = "values.$id";

            if (! $field || (! $field->is_active && ! $existing->has($field->id))) {
                $errors[$key] = 'This measurement field is not available.';
            } elseif ($field->data_type === 'text') {
                if (mb_strlen($value) > 255) {
                    $errors[$key] = 'Use 255 characters or fewer.';
                }
                $values[$field->id] = $value;
            } elseif (! preg_match(self::NUMBER_RULES[$field->data_type], $value) || (float) $value <= 0) {
                $errors[$key] = $field->data_type === 'integer'
                    ? 'Enter a whole number above zero.'
                    : 'Enter a number above zero, with up to 2 decimals.';
            } else {
                $values[$field->id] = (string) (float) $value;
            }
        }

        // A required field matters only when its garment is being measured.
        $categories = $fields->only(array_keys($values))->pluck('category')->unique();

        foreach ($fields->where('is_active', true)->where('is_required', true)->whereIn('category', $categories) as $field) {
            if (! isset($values[$field->id]) && ! isset($errors["values.{$field->id}"])) {
                $errors["values.{$field->id}"] = "{$field->label} is required.";
            }
        }

        if (! $errors && ! $values) {
            $errors['values'] = 'Enter at least one measurement.';
        }

        if ($errors) {
            throw ValidationException::withMessages($errors);
        }

        return $values;
    }

    private function writeValues(MeasurementRecord $record, array $values): void
    {
        foreach ($values as $fieldId => $value) {
            $record->values()->create(['measurement_field_id' => $fieldId, 'value' => $value]);
        }
    }
}
