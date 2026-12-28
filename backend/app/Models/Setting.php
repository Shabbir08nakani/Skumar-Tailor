<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    public const ALLOW_NEGATIVE_STOCK = 'allow_negative_stock';

    protected $primaryKey = 'key';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $fillable = ['key', 'value'];

    public static function enabled(string $key): bool
    {
        return static::query()->find($key)?->value === '1';
    }

    public static function toggle(string $key, bool $on): void
    {
        static::query()->updateOrCreate(['key' => $key], ['value' => $on ? '1' : '0']);
    }
}
