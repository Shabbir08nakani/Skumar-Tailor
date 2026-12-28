<?php

namespace App\Models;

use App\Models\Concerns\HasListQuery;
use App\Models\Concerns\TracksEditor;
use Database\Factories\CustomerFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Customer extends Model
{
    /** @use HasFactory<CustomerFactory> */
    use HasFactory, HasListQuery, TracksEditor;

    protected $fillable = ['name', 'mobile_number', 'alternate_mobile_number', 'address', 'notes'];

    protected $attributes = ['is_active' => true];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'deactivated_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        // Built from the row id, so two admins saving at once cannot get the same one.
        static::created(function (Customer $customer): void {
            $customer->customer_id = sprintf('CUS-%06d', $customer->id);
            $customer->saveQuietly();
        });
    }

    public static function searchable(): array
    {
        return ['name', 'mobile_number', 'customer_id'];
    }

    public static function sortable(): array
    {
        return ['name', 'customer_id', 'created_at'];
    }
}
