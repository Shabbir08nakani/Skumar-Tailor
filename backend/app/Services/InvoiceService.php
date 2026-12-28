<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Payment;
use App\Models\Setting;
use App\Support\Money;
use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as Document;

/** One invoice for each order, always drawn from the order as it is now. */
class InvoiceService
{
    public function number(Order $order): string
    {
        return preg_replace('/^ORD/', 'INV', $order->order_number);
    }

    public function pdf(Order $order): Document
    {
        // Embeds only the letters used, which keeps the file small enough to send.
        return Pdf::loadView('invoices.order', $this->data($order))
            ->setOption('isFontSubsettingEnabled', true)
            ->setPaper('a4');
    }

    /** @return array<string, mixed> everything the template prints */
    public function data(Order $order): array
    {
        $order->loadMissing(['customer', 'group', 'items.cloths.cloth', 'payments']);

        return [
            'order' => $order,
            'number' => $this->number($order),
            'shop' => Setting::shop(),
            'logo' => 'data:image/svg+xml;base64,'.base64_encode(file_get_contents(resource_path('images/logo.svg'))),
            // Voided entries were mistakes, so the customer does not see them.
            'payments' => $order->payments->reject(fn (Payment $payment) => $payment->voided_at !== null),
            'money' => fn (string|int|float $amount) => Money::rupees(Money::paise($amount)),
        ];
    }
}
