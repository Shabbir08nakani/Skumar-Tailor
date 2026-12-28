<?php

namespace App\Http\Resources;

use App\Models\OrderItem;
use App\Models\OrderItemCloth;
use App\Models\OrderItemMeasurement;
use App\Models\OrderStageChange;
use App\Models\Payment;
use App\Support\Quantity;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'order_number' => $this->order_number,
            'order_date' => $this->order_date->toDateString(),
            'expected_delivery_date' => $this->expected_delivery_date?->toDateString(),
            'status' => $this->status,
            'total_amount' => $this->total_amount,
            'paid_amount' => $this->paid_amount,
            'balance' => $this->balance(),
            'payment_status' => $this->payment_status,
            'notes' => $this->notes,
            'delivered_at' => $this->delivered_at,
            'cancelled_at' => $this->cancelled_at,
            'cancelled_by_party' => $this->cancelled_by_party,
            'cancel_reason' => $this->cancel_reason,
            'customer' => $this->whenLoaded('customer', fn () => $this->customer->only(['id', 'customer_id', 'name', 'mobile_number'])),
            'group' => $this->whenLoaded('group', fn () => $this->group?->only(['id', 'name', 'code'])),
            'quantity' => $this->whenAggregated('items', 'quantity', 'sum', fn ($value) => (int) $value),
            'items' => $this->whenLoaded('items', fn () => $this->items->map(fn (OrderItem $item) => [
                'id' => $item->id,
                'garment' => $item->garment,
                'quantity' => $item->quantity,
                'unit_price' => $item->unit_price,
                'measurement_record_id' => $item->measurement_record_id,
                'measured_on' => $item->measurements->first()?->measured_on->toDateString(),
                'cloths' => $item->cloths->map(fn (OrderItemCloth $used) => [
                    'id' => $used->id,
                    'inventory_item_id' => $used->inventory_item_id,
                    'item_code' => $used->cloth->item_code,
                    'name' => $used->cloth->name,
                    'unit' => $used->cloth->unit,
                    'quantity' => $used->quantity === null ? null : Quantity::display($used->quantity),
                ]),
                'measurements' => $item->measurements->map(fn (OrderItemMeasurement $value) => $value->only(['field_code', 'label', 'unit', 'value'])),
            ])),
            'stages' => $this->whenLoaded('stageChanges', fn () => $this->stageChanges->map(fn (OrderStageChange $change) => [
                'status' => $change->status,
                'at' => $change->created_at,
                'by' => $change->user?->name,
            ])),
            'payments' => $this->whenLoaded('payments', fn () => $this->payments->map(fn (Payment $payment) => [
                'id' => $payment->id,
                'type' => $payment->type,
                'amount' => $payment->amount,
                'paid_on' => $payment->paid_on->toDateString(),
                'method' => $payment->method,
                'note' => $payment->note,
                'recorded_by' => $payment->recorder?->name,
                'voided_at' => $payment->voided_at,
                'void_reason' => $payment->void_reason,
            ])),
        ];
    }
}
