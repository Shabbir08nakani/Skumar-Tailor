<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class InventoryMovement extends Model
{
    public const UPDATED_AT = null;

    /** Types that add to stock; the others take from it. */
    public const ADDS = ['in', 'adjust_in'];

    protected $fillable = ['type', 'quantity', 'balance_after', 'moved_on', 'reason', 'reference', 'corrects_movement_id', 'created_by'];

    protected function casts(): array
    {
        return ['quantity' => 'decimal:3', 'balance_after' => 'decimal:3', 'moved_on' => 'date'];
    }

    protected static function booted(): void
    {
        $refuse = fn () => throw new LogicException('Stock movements cannot be changed. Post a correction instead.');

        static::updating($refuse);
        static::deleting($refuse);
    }

    /** @return BelongsTo<User, $this> */
    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
