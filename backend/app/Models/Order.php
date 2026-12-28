<?php

namespace App\Models;

use App\Models\Concerns\HasListQuery;
use App\Models\Concerns\HasPublicId;
use App\Models\Concerns\TracksEditor;
use App\Support\Money;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    use HasListQuery, HasPublicId, TracksEditor;

    public const RECEIVED = 'received';

    public const COMPLETED = 'completed';

    public const DELIVERED = 'delivered';

    public const CANCELLED = 'cancelled';

    public const STATUSES = [self::RECEIVED, self::COMPLETED, self::DELIVERED, self::CANCELLED];

    public const PAYMENT_STATUSES = ['unpaid', 'partially_paid', 'paid'];

    protected $fillable = ['order_date', 'expected_delivery_date', 'notes'];

    protected $attributes = ['status' => self::RECEIVED, 'total_amount' => 0, 'paid_amount' => 0, 'payment_status' => 'unpaid'];

    protected function casts(): array
    {
        return [
            'order_date' => 'date',
            'expected_delivery_date' => 'date',
            'completed_at' => 'datetime',
            'delivered_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'total_amount' => 'decimal:2',
            'paid_amount' => 'decimal:2',
        ];
    }

    public static function publicIdColumn(): string
    {
        return 'order_number';
    }

    public static function publicIdPrefix(): string
    {
        return 'ORD';
    }

    /** @return BelongsTo<Customer, $this> */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /** @return BelongsTo<Group, $this> */
    public function group(): BelongsTo
    {
        return $this->belongsTo(Group::class);
    }

    /** @return HasMany<OrderItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class)->orderBy('id');
    }

    /** @return HasMany<Payment, $this> */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class)->orderBy('id');
    }

    /** A cancelled order owes nothing. */
    public function balance(): string
    {
        return Money::fromPaise($this->status === self::CANCELLED
            ? 0
            : Money::paise($this->total_amount) - Money::paise($this->paid_amount));
    }

    /** Orders are also found through their customer. */
    public function scopeSearch(Builder $query, ?string $term): void
    {
        if (blank($term)) {
            return;
        }

        $like = '%'.addcslashes($term, '%_\\').'%';

        $query->where(fn (Builder $query) => $query
            ->where('order_number', 'like', $like)
            ->orWhereHas('customer', fn (Builder $customer) => $customer->search($term)));
    }

    public static function searchable(): array
    {
        return ['order_number'];
    }

    public static function sortable(): array
    {
        return ['order_number', 'order_date', 'expected_delivery_date', 'total_amount'];
    }
}
