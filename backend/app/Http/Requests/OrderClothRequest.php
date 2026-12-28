<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ValidatesQuantities;
use App\Models\InventoryItem;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class OrderClothRequest extends FormRequest
{
    use ValidatesQuantities;

    public function authorize(): bool
    {
        return Gate::allows('update', $this->route('order')) && Gate::allows('viewAny', InventoryItem::class);
    }

    public function rules(): array
    {
        $unit = InventoryItem::find($this->integer('inventory_item_id'))?->unit;

        return [
            'inventory_item_id' => ['required', 'integer', 'exists:inventory_items,id'],
            'quantity' => ['nullable', 'gt:0', ...$this->quantityRules($unit)],
        ];
    }
}
