<?php

namespace App\Http\Requests\Concerns;

use App\Models\InventoryItem;

trait ValidatesQuantities
{
    /** Whole numbers for pieces, decimals for metres. */
    protected function quantityRules(?string $unit): array
    {
        return ['numeric', 'decimal:0,'.(InventoryItem::UNITS[$unit] ?? 2), 'max:99999999'];
    }
}
