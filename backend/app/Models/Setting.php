<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    public const ALLOW_NEGATIVE_STOCK = 'allow_negative_stock';

    /** Printed on invoices. */
    public const SHOP = ['shop_name', 'shop_address', 'shop_phone', 'shop_gstin', 'invoice_terms'];

    protected $primaryKey = 'key';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $fillable = ['key', 'value'];

    public static function enabled(string $key): bool
    {
        return static::query()->find($key)?->value === '1';
    }

    /** @return array<string, string> shop details, with the name filled in until one is saved */
    public static function shop(): array
    {
        $saved = static::query()->whereIn('key', self::SHOP)->pluck('value', 'key');

        return collect(self::SHOP)
            ->mapWithKeys(fn (string $key) => [$key => $saved[$key] ?? ($key === 'shop_name' ? 'Skumar Tailors' : '')])
            ->all();
    }

    public static function toggle(string $key, bool $on): void
    {
        static::query()->updateOrCreate(['key' => $key], ['value' => $on ? '1' : '0']);
    }
}
