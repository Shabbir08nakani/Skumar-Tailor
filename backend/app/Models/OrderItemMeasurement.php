<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A point-in-time copy. It never reads from the live measurement or field. */
class OrderItemMeasurement extends Model
{
    public $timestamps = false;

    protected $fillable = ['field_code', 'label', 'unit', 'data_type', 'value', 'measured_on'];

    protected function casts(): array
    {
        return ['measured_on' => 'date', 'replaced_at' => 'datetime'];
    }
}
