<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use App\Support\Money;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Every change to money goes through here, with the order row locked. */
class PaymentService
{
    public function __construct(private readonly OrderLock $lock) {}

    public function record(Order $order, array $data): Order
    {
        return $this->lock->run($order, function (Order $order) use ($data): void {
            $this->add($order, $data);
        });
    }

    /** Adds an entry to an order that the caller has already locked. */
    public function add(Order $order, array $data): void
    {
        $amount = Money::paise($data['amount']);
        $paid = Money::paise($order->paid_amount);

        if ($data['type'] === Payment::REFUND) {
            $this->rejectIf($amount > $paid, 'A return cannot be more than the amount paid.');
        } else {
            abort_if($order->status === Order::CANCELLED, 409, 'A cancelled order cannot take payments.');
            $this->rejectIf($amount > Money::paise($order->total_amount) - $paid, 'This is more than the balance due.');
        }

        $order->payments()->create($data);
        $this->recalculate($order);
    }

    public function void(Order $order, Payment $payment, string $reason, User $by): Order
    {
        return $this->lock->run($order, function (Order $order) use ($payment, $reason, $by): void {
            $payment->refresh();
            abort_if($payment->voided_at !== null, 409, 'This entry is already voided.');

            $payment->forceFill(['voided_at' => now(), 'voided_by' => $by->id, 'void_reason' => $reason])->save();
            $this->recalculate($order);

            // Voiding money received must not leave more returned than was taken.
            abort_if(Money::paise($order->paid_amount) < 0, 409, 'Void the return entry first.');
            // Nor may voiding a return leave more paid than the order costs.
            abort_if(
                $payment->type === Payment::REFUND && Money::paise($order->paid_amount) > Money::paise($order->total_amount),
                409,
                'Void a later payment first.',
            );
        });
    }

    /** Sets the order's paid amount and payment status from its entries. */
    public function recalculate(Order $order): void
    {
        $paid = DB::table('payments')
            ->where('order_id', $order->id)
            ->whereNull('voided_at')
            ->get(['type', 'amount'])
            ->sum(fn ($entry) => Money::paise($entry->amount) * ($entry->type === Payment::REFUND ? -1 : 1));

        $order->forceFill([
            'paid_amount' => Money::fromPaise($paid),
            'payment_status' => match (true) {
                $paid <= 0 => 'unpaid',
                $paid >= Money::paise($order->total_amount) => 'paid',
                default => 'partially_paid',
            },
        ])->save();
    }

    private function rejectIf(bool $condition, string $message): void
    {
        if ($condition) {
            throw ValidationException::withMessages(['amount' => $message]);
        }
    }
}
