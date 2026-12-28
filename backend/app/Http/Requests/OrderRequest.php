<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ValidatesPayments;
use App\Models\Order;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

class OrderRequest extends FormRequest
{
    use ValidatesPayments;

    public function authorize(): bool
    {
        $order = $this->route('order');

        return $order ? Gate::allows('update', $order) : Gate::allows('create', Order::class);
    }

    /** Garment names match measurement categories, so keep them in one form. */
    protected function prepareForValidation(): void
    {
        if (is_array($this->input('items'))) {
            $this->merge(['items' => array_map(function ($item) {
                if (is_array($item) && is_string($item['garment'] ?? null)) {
                    $item['garment'] = Str::lower(trim($item['garment']));
                }

                return $item;
            }, $this->input('items'))]);
        }
    }

    public function rules(): array
    {
        $creating = ! $this->route('order');
        $presence = $creating ? 'required' : 'sometimes';
        $today = now('Asia/Kolkata')->toDateString();

        return [
            'customer_id' => $creating ? ['required', 'integer', 'exists:customers,id'] : ['prohibited'],
            'group_id' => ['nullable', 'integer', 'exists:groups,id'],
            'order_date' => [$presence, 'required', 'date_format:Y-m-d', "before_or_equal:$today"],
            'expected_delivery_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:order_date'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'items' => [$presence, 'array', 'min:1', 'max:50'],
            'items.*.id' => $creating ? ['prohibited'] : ['nullable', 'integer'],
            'items.*.garment' => ['required', 'string', 'max:40'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:10000'],
            'items.*.unit_price' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:99999999'],
            'items.*.measurement_record_id' => ['nullable', 'integer'],
            'items.*.refresh_measurement' => ['sometimes', 'boolean'],
            ...($creating ? $this->paymentRules('advance.', 'nullable') : []),
        ];
    }

    public function attributes(): array
    {
        return [
            'items.*.garment' => 'garment',
            'items.*.quantity' => 'quantity',
            'items.*.unit_price' => 'price',
            'advance.amount' => 'advance',
            'advance.method' => 'method',
        ];
    }
}
