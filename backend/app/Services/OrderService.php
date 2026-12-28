<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Group;
use App\Models\MeasurementField;
use App\Models\MeasurementRecord;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use App\Support\Money;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderService
{
    public function __construct(
        private readonly OrderLock $lock,
        private readonly PaymentService $payments,
    ) {}

    public function create(array $data): Order
    {
        $customer = Customer::findOrFail($data['customer_id']);
        $customer->assertActive('Reactivate this customer before taking an order.');

        return DB::transaction(function () use ($data, $customer): Order {
            $order = new Order($data);
            $order->customer()->associate($customer);
            $this->setGroup($order, $data['group_id'] ?? null);
            $order->save();
            $this->saveItems($order, $data['items']);

            if (Money::paise($data['advance']['amount'] ?? 0) > 0) {
                $this->payments->add($order, [...$data['advance'], 'type' => 'advance', 'paid_on' => $data['order_date']]);
            }

            return $order;
        });
    }

    /** Items and prices can change until the order is completed. */
    public function update(Order $order, array $data): Order
    {
        return $this->lock->run($order, function (Order $order) use ($data): void {
            abort_if($order->status === Order::CANCELLED, 409, 'A cancelled order cannot be changed.');

            $order->fill($data);

            if (isset($data['items'])) {
                abort_if($order->status !== Order::RECEIVED, 409, 'Items can only change while the order is received.');
                $this->setGroup($order, $data['group_id'] ?? null);
                $this->saveItems($order, $data['items']);
                $this->payments->recalculate($order);
            }

            $order->save();
        });
    }

    public function moveStage(Order $order, string $stage): Order
    {
        return $this->lock->run($order, function (Order $order) use ($stage): void {
            abort_unless(in_array($stage, Order::STAGE_MOVES[$order->status] ?? [], true), 409, 'The order cannot move to that stage from here.');
            $order->forceFill(['status' => $stage])->save();
        });
    }

    public function complete(Order $order): Order
    {
        return $this->lock->run($order, function (Order $order): void {
            $this->assertStatus($order, Order::IN_WORK, 'Only an order still being made can be completed.');
            $order->forceFill(['status' => Order::COMPLETED, 'completed_at' => now()])->save();
        });
    }

    public function deliver(Order $order, User $by): Order
    {
        return $this->lock->run($order, function (Order $order) use ($by): void {
            $this->assertStatus($order, [Order::COMPLETED], 'Only a completed order can be delivered.');
            $order->forceFill(['status' => Order::DELIVERED, 'delivered_at' => now(), 'delivered_by' => $by->id])->save();
        });
    }

    /** $data: cancelled_by_party, reason and, if money went back, refund. */
    public function cancel(Order $order, array $data, User $by): Order
    {
        return $this->lock->run($order, function (Order $order) use ($data, $by): void {
            $this->assertStatus($order, [...Order::IN_WORK, Order::COMPLETED], 'This order can no longer be cancelled.');

            $order->forceFill([
                'status' => Order::CANCELLED,
                'cancelled_at' => now(),
                'cancelled_by' => $by->id,
                'cancelled_by_party' => $data['cancelled_by_party'],
                'cancel_reason' => $data['reason'],
            ])->save();

            if (isset($data['refund'])) {
                $this->payments->add($order, [...$data['refund'], 'type' => 'refund', 'paid_on' => now('Asia/Kolkata')->toDateString()]);
            }
        });
    }

    private function assertStatus(Order $order, array $allowed, string $message): void
    {
        abort_unless(in_array($order->status, $allowed, true), 409, $message);
    }

    private function setGroup(Order $order, ?int $groupId): void
    {
        if ($groupId === $order->group_id) {
            return;
        }

        if ($groupId !== null) {
            $group = Group::findOrFail($groupId);
            $group->assertActive('Reactivate this group before using it on an order.');

            if (! $group->customers()->whereKey($order->customer_id)->exists()) {
                throw ValidationException::withMessages(['group_id' => 'This customer is not a member of that group.']);
            }
        }

        $order->group_id = $groupId;
    }

    /** Creates, updates and removes items to match the input, then sets the order total. */
    private function saveItems(Order $order, array $input): void
    {
        $existing = $order->items()->get()->keyBy('id');
        $fields = MeasurementField::query()->ordered()->get();
        $total = 0;
        $kept = [];

        foreach (array_values($input) as $index => $data) {
            $item = isset($data['id']) ? $existing->get($data['id']) : new OrderItem;
            $this->rejectIf(! $item || in_array($item->id, $kept, true), "items.$index.garment", 'This item is not part of the order.');

            $recordId = $data['measurement_record_id'] ?? null;
            $retake = ($data['refresh_measurement'] ?? false)
                || ! $item->exists
                || $item->garment !== $data['garment']
                || $item->measurement_record_id !== $recordId;

            // Checked only when copying, so an old order still saves after fields change.
            $copy = $retake ? $this->measurementCopy($order, $data['garment'], $recordId, $fields, "items.$index.measurement_record_id") : [];

            $item->fill([
                'garment' => $data['garment'],
                'quantity' => $data['quantity'],
                'unit_price' => $data['unit_price'],
                'measurement_record_id' => $recordId,
            ]);
            $order->items()->save($item);

            if ($retake) {
                $item->measurements()->update(['replaced_at' => now()]);
                $item->measurements()->createMany($copy);
            }

            $kept[] = $item->id;
            $total += Money::paise($data['unit_price']) * $data['quantity'];
        }

        $order->items()->whereKeyNot($kept)->delete();

        $this->rejectIf($total > 999_999_999_99, 'items', 'The order total is too large.');
        $this->rejectIf($total < Money::paise($order->paid_amount), 'items', 'The total cannot be less than the amount already paid.');
        $order->forceFill(['total_amount' => Money::fromPaise($total)])->save();
    }

    /** A garment with measurement fields needs a measurement that covers it. */
    private function measurementCopy(Order $order, string $garment, ?int $recordId, $fields, string $key): array
    {
        $ofGarment = $fields->where('category', $garment);

        if ($recordId === null) {
            $this->rejectIf($ofGarment->where('is_active', true)->isNotEmpty(), $key, "Choose a measurement for this $garment.");

            return [];
        }

        $record = MeasurementRecord::query()->where('customer_id', $order->customer_id)->find($recordId);
        $this->rejectIf(! $record, $key, 'This measurement does not belong to the customer.');

        $values = $record->values()->pluck('value', 'measurement_field_id');
        $copy = $ofGarment->filter(fn (MeasurementField $field) => $values->has($field->id))
            ->map(fn (MeasurementField $field) => [
                'field_code' => $field->code,
                'label' => $field->label,
                'unit' => $field->unit,
                'data_type' => $field->data_type,
                'value' => $values[$field->id],
                'measured_on' => $record->measured_on,
            ])
            ->values()
            ->all();

        $this->rejectIf($ofGarment->isNotEmpty() && ! $copy, $key, "That measurement has no $garment values.");
        $record->markUsed();

        return $copy;
    }

    private function rejectIf(bool $condition, string $key, string $message): void
    {
        if ($condition) {
            throw ValidationException::withMessages([$key => $message]);
        }
    }
}
