<?php

namespace App\Models;

use App\Models\Concerns\Deactivatable;
use App\Models\Concerns\HasListQuery;
use App\Models\Concerns\HasPublicId;
use App\Models\Concerns\TracksEditor;
use Database\Factories\CustomerFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Customer extends Model
{
    /** @use HasFactory<CustomerFactory> */
    use Deactivatable, HasFactory, HasListQuery, HasPublicId, TracksEditor;

    protected $fillable = ['name', 'mobile_number', 'alternate_mobile_number', 'address', 'notes'];

    public static function publicIdColumn(): string
    {
        return 'customer_id';
    }

    public static function publicIdPrefix(): string
    {
        return 'CUS';
    }

    /** @return HasMany<MeasurementRecord, $this> */
    public function measurements(): HasMany
    {
        return $this->hasMany(MeasurementRecord::class);
    }

    /** @return HasMany<Order, $this> */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /** @return BelongsToMany<Group, $this> */
    public function groups(): BelongsToMany
    {
        return $this->belongsToMany(Group::class, 'customer_group')->withTimestamps();
    }

    public function scopeUsingNumber(Builder $query, ?string $number): void
    {
        $query->where(fn (Builder $query) => $query
            ->where('mobile_number', $number)
            ->orWhere('alternate_mobile_number', $number));
    }

    public static function searchable(): array
    {
        return ['name', 'mobile_number', 'alternate_mobile_number', 'customer_id'];
    }

    public static function sortable(): array
    {
        return ['name', 'customer_id', 'created_at'];
    }
}
