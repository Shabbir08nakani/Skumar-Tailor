<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OrderItem extends Model
{
    public $timestamps = false;

    protected $fillable = ['garment', 'quantity', 'unit_price', 'measurement_record_id'];

    protected function casts(): array
    {
        return ['quantity' => 'integer', 'unit_price' => 'decimal:2'];
    }

    /** @return HasMany<OrderItemCloth, $this> */
    public function cloths(): HasMany
    {
        return $this->hasMany(OrderItemCloth::class)->orderBy('id');
    }

    /** The current copy of the measurement. */
    public function measurements(): HasMany
    {
        return $this->hasMany(OrderItemMeasurement::class)->whereNull('replaced_at')->orderBy('id');
    }
}
