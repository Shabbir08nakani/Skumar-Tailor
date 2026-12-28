<?php

namespace App\Services;

use App\Models\InventoryItem;
use App\Models\InventoryMovement;
use App\Models\Setting;
use App\Models\User;
use App\Support\Permissions;
use App\Support\Quantity;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** The only place stock changes. Balance and ledger are written together. */
class StockService
{
    /** $data: quantity, moved_on and optionally reason, reference, corrects_movement_id. */
    public function move(InventoryItem $item, string $type, array $data, User $by): InventoryMovement
    {
        return DB::transaction(function () use ($item, $type, $data, $by): InventoryMovement {
            // Locked so two admins cannot both spend the same stock.
            $item = InventoryItem::query()->lockForUpdate()->findOrFail($item->id);
            $item->assertActive('Reactivate this item before changing its stock.');

            $quantity = Quantity::units($data['quantity']);
            $adds = in_array($type, InventoryMovement::ADDS, true);
            $balance = Quantity::units($item->available_quantity) + ($adds ? $quantity : -$quantity);

            if (! $adds && $balance < 0) {
                $this->assertMayGoNegative($item, $data, $by);
            }

            if (abs($balance) > 999_999_999_000) {
                throw ValidationException::withMessages(['quantity' => 'The stock total is too large.']);
            }

            if (isset($data['corrects_movement_id']) && ! $item->movements()->whereKey($data['corrects_movement_id'])->exists()) {
                throw ValidationException::withMessages(['corrects_movement_id' => 'That entry belongs to another item.']);
            }

            $movement = $item->movements()->create([
                ...$data,
                'type' => $type,
                'quantity' => Quantity::fromUnits($quantity),
                'balance_after' => Quantity::fromUnits($balance),
                'created_by' => $by->id,
            ]);
            $item->forceFill(['available_quantity' => Quantity::fromUnits($balance)])->save();

            return $movement;
        });
    }

    /** Blocked unless the setting is on, and then only for Super Admin with a reason. */
    private function assertMayGoNegative(InventoryItem $item, array $data, User $by): void
    {
        $allowed = Setting::enabled(Setting::ALLOW_NEGATIVE_STOCK)
            && $by->hasRole(Permissions::SUPER_ADMIN)
            && filled($data['reason'] ?? null);

        if (! $allowed) {
            $available = Quantity::display($item->available_quantity);

            throw ValidationException::withMessages(['quantity' => "Only $available {$item->unit} in stock."]);
        }
    }
}
