<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Invoice {{ $order->order_number }}</title>
    <style>
        body { font-family: Arial, Helvetica, sans-serif; color: #111; margin: 0; padding: 32px; font-size: 14px; }
        .sheet { max-width: 780px; margin: 0 auto; }
        h1 { font-size: 26px; margin: 0 0 4px; }
        .muted { color: #666; }
        table { width: 100%; border-collapse: collapse; margin-top: 24px; }
        th { text-align: left; border-bottom: 2px solid #111; padding: 8px 6px; }
        td { border-bottom: 1px solid #ddd; padding: 8px 6px; }
        .num { text-align: right; white-space: nowrap; }
        .row { display: flex; justify-content: space-between; gap: 24px; }
        .totals td { border: 0; padding: 4px 6px; }
        .totals .grand td { border-top: 2px solid #111; font-weight: bold; font-size: 16px; }
        .actions { margin-bottom: 24px; }
        @media print { .actions { display: none; } body { padding: 0; } }
    </style>
</head>
<body>
<div class="sheet">
    <div class="actions"><button onclick="window.print()">Print / Save as PDF</button></div>

    <div class="row">
        <div>
            <h1>{{ $shop['name'] }}</h1>
            @if ($shop['address'])<div style="white-space: pre-line;">{{ $shop['address'] }}</div>@endif
            @if ($shop['phone'])<div>{{ $shop['phone'] }}</div>@endif
            @if ($shop['email'])<div>{{ $shop['email'] }}</div>@endif
        </div>
        <div style="text-align: right;">
            <div style="font-size: 20px; font-weight: bold;">INVOICE</div>
            <div>No. {{ $order->order_number }}</div>
            <div class="muted">{{ $order->created_at->timezone(config('sportfit.display_timezone'))->format('d M Y') }}</div>
        </div>
    </div>

    <div class="row" style="margin-top: 28px;">
        <div>
            <strong>Bill / deliver to</strong>
            @foreach ($order->address_lines as $line)<div>{{ $line }}</div>@endforeach
            <div>{{ $order->email }}</div>
        </div>
        <div style="text-align: right;">
            <strong>Payment</strong>
            <div>Cash on delivery</div>
        </div>
    </div>

    <table>
        <thead><tr><th>Item</th><th class="num">Price</th><th class="num">Qty</th><th class="num">Total</th></tr></thead>
        <tbody>
            @foreach ($order->items as $item)
                <tr>
                    <td>{{ $item->product_name }}@if ($item->variant_label && $item->variant_label !== 'Standard') <span class="muted">({{ $item->variant_label }})</span>@endif</td>
                    <td class="num">{{ \App\Support\Money::format($item->unit_price_minor) }}</td>
                    <td class="num">{{ $item->quantity }}</td>
                    <td class="num">{{ \App\Support\Money::format($item->total_price_minor) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="totals" style="width: 280px; margin-left: auto;">
        <tr><td>Subtotal</td><td class="num">{{ \App\Support\Money::format($order->subtotal_minor) }}</td></tr>
        <tr><td>Delivery</td><td class="num">{{ \App\Support\Money::format($order->shipping_fee_minor) }}</td></tr>
        <tr class="grand"><td>Total</td><td class="num">{{ \App\Support\Money::format($order->total_minor) }}</td></tr>
    </table>

    <p class="muted" style="margin-top: 32px;">Thank you for your order.</p>
</div>
</body>
</html>
