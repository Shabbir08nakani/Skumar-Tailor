<?php

namespace App\Models;

use App\Models\Concerns\Deactivatable;
use App\Models\Concerns\HasListQuery;
use App\Models\Concerns\TracksEditor;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InventoryItem extends Model
{
    use Deactivatable, HasListQuery, TracksEditor;

    /** Unit name and how many decimals it allows. */
    public const UNITS = ['metre' => 2, 'piece' => 0, 'box' => 0, 'roll' => 0];

    /** Generated numbers look like this, so typed ones may not. */
    public const GENERATED_CODE = '/^ITM-\d+$/';

    protected $fillable = ['item_code', 'name', 'category_id', 'unit', 'minimum_stock', 'description'];

    protected $attributes = ['available_quantity' => 0, 'minimum_stock' => 0];

    protected function casts(): array
    {
        return ['available_quantity' => 'decimal:3', 'minimum_stock' => 'decimal:3'];
    }

    protected static function booted(): void
    {
        // The shop's own cloth number is kept; otherwise one is made from the row id.
        static::created(function (InventoryItem $item): void {
            if (blank($item->item_code)) {
                $item->item_code = sprintf('ITM-%06d', $item->id);
                $item->saveQuietly();
            }
        });
    }

    /** @return BelongsTo<InventoryCategory, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(InventoryCategory::class);
    }

    /** @return HasMany<InventoryMovement, $this> */
    public function movements(): HasMany
    {
        return $this->hasMany(InventoryMovement::class);
    }

    public function scopeLowStock(Builder $query): void
    {
        $query->where('is_active', true)->whereColumn('available_quantity', '<=', 'minimum_stock');
    }

    public static function searchable(): array
    {
        return ['name', 'item_code'];
    }

    public static function sortable(): array
    {
        return ['name', 'item_code', 'available_quantity', 'created_at'];
    }
}
