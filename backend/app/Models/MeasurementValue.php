<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MeasurementValue extends Model
{
    public $timestamps = false;

    protected $fillable = ['measurement_field_id', 'value'];

    /** @return BelongsTo<MeasurementField, $this> */
    public function field(): BelongsTo
    {
        return $this->belongsTo(MeasurementField::class, 'measurement_field_id');
    }
}
