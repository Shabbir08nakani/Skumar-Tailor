<?php

namespace App\Http\Requests;

class InventoryListRequest extends ListRequest
{
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'category_id' => ['nullable', 'integer'],
            'low_stock' => ['nullable', 'boolean'],
        ];
    }
}
