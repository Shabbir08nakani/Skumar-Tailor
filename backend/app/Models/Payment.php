<?php

namespace App\Models;

use App\Models\Concerns\TracksEditor;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A record of money handed over at the shop. Wrong entries are voided, not edited. */
class Payment extends Model
{
    use TracksEditor;

    public const RECEIVING_TYPES = ['advance', 'partial', 'final'];

    public const REFUND = 'refund';

    public const METHODS = ['cash', 'upi', 'card', 'other'];

    protected $fillable = ['type', 'amount', 'paid_on', 'method', 'note'];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'paid_on' => 'date', 'voided_at' => 'datetime'];
    }

    /** @return BelongsTo<User, $this> */
    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
