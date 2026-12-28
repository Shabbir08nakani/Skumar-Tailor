<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>{{ $number }}</title>
{{-- The layout uses tables because the PDF library does not support flexbox or grid. --}}
<style>
    @page { margin: 36px 40px 60px; }
    body { font-family: DejaVu Sans, sans-serif; font-size: 10.5px; color: #1d1c19; line-height: 1.45; }
    table { width: 100%; border-collapse: collapse; }
    td, th { vertical-align: top; text-align: left; }
    .num { text-align: right; white-space: nowrap; }
    .muted { color: #6b665d; }
    .label { font-size: 8.5px; letter-spacing: 1.2px; text-transform: uppercase; color: #a77b22; }
    h1 { font-family: DejaVu Serif, serif; font-size: 24px; color: #1f4a3f; margin: 0; letter-spacing: 1px; }
    .rule { border-top: 1.5px dashed #c4953a; margin: 16px 0; }
    .items th { background: #1f4a3f; color: #fdfbf6; padding: 7px 8px; font-size: 9px; text-transform: uppercase; }
    .items td { padding: 8px; border-bottom: 1px solid #e6e1d8; }
    .totals td { padding: 4px 8px; }
    .totals .due td { border-top: 1.5px solid #1f4a3f; font-size: 13px; font-weight: bold; padding-top: 8px; }
    .stamp { display: inline-block; border: 2px solid; padding: 4px 14px; font-weight: bold; letter-spacing: 2px; }
    .paid { color: #2a6a44; }
    .cancelled { color: #a3342b; }
    .footer { position: fixed; bottom: -36px; left: 0; right: 0; text-align: center; font-size: 9px; color: #6b665d; }
</style>
</head>
<body>
<div class="footer">Thank you for choosing {{ $shop['shop_name'] }}.</div>

<table>
    <tr>
        <td style="width: 55%">
            <img src="{{ $logo }}" style="height: 52px" alt="">
            <div style="margin-top: 8px">
                <strong>{{ $shop['shop_name'] }}</strong><br>
                @if ($shop['shop_address']) {!! nl2br(e($shop['shop_address'])) !!}<br> @endif
                @if ($shop['shop_phone']) Phone: {{ $shop['shop_phone'] }}<br> @endif
                @if ($shop['shop_gstin']) GSTIN: {{ $shop['shop_gstin'] }} @endif
            </div>
        </td>
        <td class="num">
            <h1>INVOICE</h1>
            <div style="margin-top: 6px">
                <strong>{{ $number }}</strong><br>
                <span class="muted">Order</span> {{ $order->order_number }}<br>
                <span class="muted">Date</span> {{ $order->order_date->format('d M Y') }}<br>
                @if ($order->delivered_at)
                    <span class="muted">Delivered</span> {{ $order->delivered_at->timezone('Asia/Kolkata')->format('d M Y') }}
                @elseif ($order->expected_delivery_date && $order->status !== 'cancelled')
                    <span class="muted">Delivery by</span> {{ $order->expected_delivery_date->format('d M Y') }}
                @endif
            </div>
        </td>
    </tr>
</table>

<div class="rule"></div>

<table>
    <tr>
        <td style="width: 55%">
            <div class="label">Billed to</div>
            <strong>{{ $order->customer->name }}</strong><br>
            {{ $order->customer->mobile_number }}<br>
            {{ $order->customer->address }}
            @if ($order->group)<br><span class="muted">Group:</span> {{ $order->group->name }}@endif
        </td>
        <td class="num">
            @if ($order->status === 'cancelled')
                <span class="stamp cancelled">CANCELLED</span>
            @elseif ($order->payment_status === 'paid')
                <span class="stamp paid">PAID</span>
            @endif
        </td>
    </tr>
</table>

<table class="items" style="margin-top: 18px">
    <thead>
        <tr><th style="width: 6%">#</th><th>Item</th><th class="num">Qty</th><th class="num">Rate</th><th class="num">Amount</th></tr>
    </thead>
    <tbody>
        @foreach ($order->items as $item)
            <tr>
                <td>{{ $loop->iteration }}</td>
                <td>
                    {{ ucfirst($item->garment) }}
                    @if ($item->cloths->isNotEmpty())
                        <br><span class="muted">Cloth: {{ $item->cloths->map(fn ($used) => $used->cloth->name.' ('.$used->cloth->item_code.')')->join(', ') }}</span>
                    @endif
                </td>
                <td class="num">{{ $item->quantity }}</td>
                <td class="num">{{ $money($item->unit_price) }}</td>
                <td class="num">{{ $money($item->quantity * (float) $item->unit_price) }}</td>
            </tr>
        @endforeach
    </tbody>
</table>

<table style="margin-top: 14px">
    <tr>
        <td style="width: 55%; padding-right: 24px">
            @if ($payments->isNotEmpty())
                <div class="label">Payments</div>
                <table>
                    @foreach ($payments as $payment)
                        <tr>
                            <td>{{ $payment->paid_on->format('d M Y') }}</td>
                            <td>{{ ucfirst($payment->type) }}, {{ str_replace('_', ' ', $payment->method) }}</td>
                            <td class="num">{{ $payment->type === 'refund' ? '-' : '' }}{{ $money($payment->amount) }}</td>
                        </tr>
                    @endforeach
                </table>
            @endif
        </td>
        <td>
            <table class="totals">
                <tr><td>Total</td><td class="num">{{ $money($order->total_amount) }}</td></tr>
                <tr><td>Paid</td><td class="num">{{ $money($order->paid_amount) }}</td></tr>
                <tr class="due"><td>Balance due</td><td class="num">{{ $money($order->balance()) }}</td></tr>
            </table>
        </td>
    </tr>
</table>

@if ($shop['invoice_terms'])
    <div class="rule"></div>
    <div class="label">Terms</div>
    <div class="muted">{!! nl2br(e($shop['invoice_terms'])) !!}</div>
@endif
</body>
</html>
