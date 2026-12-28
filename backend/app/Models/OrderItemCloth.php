<?php

namespace App\Models;

use App\Models\Concerns\TracksEditor;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderItemCloth extends Model
{
    use TracksEditor;

    protected $fillable = ['inventory_item_id', 'quantity'];

    /** @return BelongsTo<InventoryItem, $this> */
    public function cloth(): BelongsTo
    {
        return $this->belongsTo(InventoryItem::class, 'inventory_item_id');
    }
}
