<?php

namespace App\Models;

use App\Models\Concerns\HasListQuery;
use App\Models\Concerns\TracksEditor;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MeasurementRecord extends Model
{
    use HasListQuery, TracksEditor;

    protected $fillable = ['title', 'measured_on', 'notes'];

    protected function casts(): array
    {
        return ['measured_on' => 'date', 'used_at' => 'datetime'];
    }

    /** @return BelongsTo<Customer, $this> */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /** @return HasMany<MeasurementValue, $this> */
    public function values(): HasMany
    {
        return $this->hasMany(MeasurementValue::class);
    }

    /** @return HasMany<MeasurementRecordVersion, $this> */
    public function versions(): HasMany
    {
        return $this->hasMany(MeasurementRecordVersion::class)->latest('id');
    }

    /** Call when an order takes this measurement, so later edits ask for confirmation. */
    public function markUsed(): void
    {
        if ($this->used_at === null) {
            $this->forceFill(['used_at' => now()])->saveQuietly();
        }
    }

    /** Records are found through their customer. */
    public function scopeSearch(Builder $query, ?string $term): void
    {
        if (filled($term)) {
            $query->whereHas('customer', fn (Builder $customer) => $customer->search($term));
        }
    }

    public static function searchable(): array
    {
        return [];
    }

    public static function sortable(): array
    {
        return ['measured_on', 'created_at'];
    }

    /** The readable state of this record, including labels and units as they are now. */
    public function snapshot(): array
    {
        $values = $this->values()->with('field')->get()
            ->sortBy([['field.category', 'asc'], ['field.sort_order', 'asc'], ['measurement_field_id', 'asc']])
            ->map(fn (MeasurementValue $value) => [
                'field_id' => $value->measurement_field_id,
                'category' => $value->field->category,
                'label' => $value->field->label,
                'unit' => $value->field->unit,
                'value' => $value->value,
            ])
            ->values()
            ->all();

        return [
            'title' => $this->title,
            'measured_on' => $this->measured_on->toDateString(),
            'notes' => $this->notes,
            'values' => $values,
        ];
    }
}
