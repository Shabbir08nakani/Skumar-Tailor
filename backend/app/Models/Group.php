<?php

namespace App\Models;

use App\Models\Concerns\Deactivatable;
use App\Models\Concerns\HasListQuery;
use App\Models\Concerns\HasPublicId;
use App\Models\Concerns\TracksEditor;
use Database\Factories\GroupFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Group extends Model
{
    /** @use HasFactory<GroupFactory> */
    use Deactivatable, HasFactory, HasListQuery, HasPublicId, TracksEditor;

    protected $fillable = ['name', 'code', 'description', 'contact_person', 'contact_number', 'address'];

    public static function publicIdColumn(): string
    {
        return 'group_id';
    }

    public static function publicIdPrefix(): string
    {
        return 'GRP';
    }

    /** @return HasMany<Order, $this> */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /** @return BelongsToMany<Customer, $this> */
    public function customers(): BelongsToMany
    {
        return $this->belongsToMany(Customer::class, 'customer_group')->withTimestamps();
    }

    public static function searchable(): array
    {
        return ['name', 'code', 'group_id', 'contact_person'];
    }

    public static function sortable(): array
    {
        return ['name', 'code', 'created_at'];
    }
}
