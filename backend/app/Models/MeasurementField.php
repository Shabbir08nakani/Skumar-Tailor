<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MeasurementField extends Model
{
    public const TYPES = ['decimal', 'integer', 'text'];

    protected $fillable = ['category', 'code', 'label', 'data_type', 'unit', 'is_required', 'sort_order', 'is_active'];

    protected $attributes = ['is_required' => false, 'is_active' => true, 'sort_order' => 0];

    protected function casts(): array
    {
        return ['is_required' => 'boolean', 'is_active' => 'boolean', 'sort_order' => 'integer'];
    }

    /** @return HasMany<MeasurementValue, $this> */
    public function values(): HasMany
    {
        return $this->hasMany(MeasurementValue::class);
    }

    public function scopeOrdered(Builder $query): void
    {
        $query->orderBy('category')->orderBy('sort_order')->orderBy('id');
    }
}
