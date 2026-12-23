<!DOCTYPE html>
<html lang="en">
<head>
    @include('partials.favicons')
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Invoice {{ $order->order_number }}</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=montserrat:400,500,600,700,800&display=swap" rel="stylesheet" />
    <style>
        /* SportFit brand: red #E31E3F, ink #0B0B0C, sand #F2F0EE, Montserrat. */
        * { box-sizing: border-box; }
        html { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        body { font-family: Montserrat, "Helvetica Neue", Arial, sans-serif; color: #0B0B0C; background: #F2F0EE; margin: 0; padding: 32px 16px; font-size: 14px; line-height: 1.5; }
        .sheet { max-width: 800px; margin: 0 auto; background: #fff; border-radius: 16px; overflow: hidden; box-shadow: 0 1px 2px rgba(11,11,12,.06), 0 12px 32px rgba(11,11,12,.06); }
        .band { background: #0B0B0C; color: #fff; padding: 28px 40px; display: flex; justify-content: space-between; align-items: center; gap: 24px; }
        .band .logo { height: 72px; width: auto; display: block; }
        .band .title { text-align: right; }
        .band .title .label { font-size: 26px; font-weight: 800; letter-spacing: .18em; }
        .band .title .no { font-size: 13px; color: rgba(255,255,255,.75); margin-top: 2px; }
        .accent { height: 4px; background: #E31E3F; }
        .body { padding: 32px 40px 36px; }
        .muted { color: #6b6b6f; }
        .eyebrow { font-size: 11px; font-weight: 700; letter-spacing: .14em; text-transform: uppercase; color: #E31E3F; margin-bottom: 6px; }
        .row { display: flex; justify-content: space-between; gap: 24px; }
        .shop .name { font-weight: 700; font-size: 15px; }
        .meta { text-align: right; }
        .meta div { white-space: nowrap; }
        .cards { display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1fr); gap: 16px; margin-top: 28px; }
        .card { background: #F2F0EE; border-radius: 12px; padding: 18px 20px; }
        table { width: 100%; border-collapse: collapse; margin-top: 28px; }
        th { text-align: left; font-size: 11px; font-weight: 700; letter-spacing: .1em; text-transform: uppercase; color: #6b6b6f; border-bottom: 2px solid #0B0B0C; padding: 10px 8px; }
        td { border-bottom: 1px solid #e7e5e2; padding: 14px 8px; vertical-align: top; }
        td.item { font-weight: 600; }
        .num { text-align: right; white-space: nowrap; }
        .totals { width: 300px; margin-left: auto; margin-top: 16px; }
        .totals td { border: 0; padding: 6px 8px; }
        .totals .grand td { border-top: 2px solid #0B0B0C; padding-top: 12px; font-weight: 800; font-size: 17px; }
        .totals .grand td.num { color: #E31E3F; }
        .thanks { margin-top: 36px; padding-top: 20px; border-top: 1px solid #e7e5e2; display: flex; justify-content: space-between; gap: 16px; align-items: center; }
        .thanks strong { font-size: 15px; }
        .actions { max-width: 800px; margin: 0 auto 16px; display: flex; justify-content: flex-end; }
        .btn { font-family: inherit; font-size: 14px; font-weight: 700; color: #fff; background: #E31E3F; border: 0; border-radius: 999px; padding: 12px 24px; min-height: 44px; cursor: pointer; }
        .btn:hover { background: #C0152F; }
        /* Phones: narrower margins, stacked blocks, long words wrap. */
        @media (max-width: 600px) {
            body { padding: 12px 8px; font-size: 13px; overflow-wrap: anywhere; }
            .band { padding: 20px; flex-direction: column; align-items: flex-start; gap: 12px; }
            .band .logo { height: 56px; }
            .band .title { text-align: left; }
            .body { padding: 22px 20px 26px; }
            .row { flex-direction: column; gap: 12px; }
            .meta { text-align: left; }
            .cards { grid-template-columns: minmax(0, 1fr); }
            th, td { padding: 10px 4px; }
            .totals { width: 100%; }
            .thanks { flex-direction: column; align-items: flex-start; }
            .actions { justify-content: stretch; } .btn { width: 100%; }
        }
        @page { margin: 12mm; }
        @media print {
            .actions { display: none; }
            body { background: #fff; padding: 0; }
            .sheet { box-shadow: none; border-radius: 0; max-width: none; }
            tr, .card { break-inside: avoid; }
        }
    </style>
</head>
<body>
<div class="actions"><button type="button" class="btn" onclick="window.print()">Print / Save as PDF</button></div>

<div class="sheet">
    <div class="band">
        <img class="logo" src="{{ asset('images/sportfit-logo.svg') }}" alt="{{ $shop['name'] }}">
        <div class="title">
            <div class="label">INVOICE</div>
            <div class="no">No. {{ $order->order_number }}</div>
        </div>
    </div>
    <div class="accent"></div>

    <div class="body">
        <div class="row">
            <div class="shop">
                <div class="name">{{ $shop['name'] }}</div>
                @if ($shop['address'])<div class="muted" style="white-space: pre-line;">{{ $shop['address'] }}</div>@endif
                @if ($shop['phone'])<div class="muted">{{ $shop['phone'] }}</div>@endif
                @if ($shop['email'])<div class="muted">{{ $shop['email'] }}</div>@endif
            </div>
            <div class="meta">
                <div class="eyebrow">Date</div>
                <div>{{ $order->created_at->timezone(config('sportfit.display_timezone'))->format('d M Y') }}</div>
            </div>
        </div>

        <div class="cards">
            <div class="card">
                <div class="eyebrow">Bill / deliver to</div>
                @foreach ($order->address_lines as $line)<div>{{ $line }}</div>@endforeach
                <div class="muted">{{ $order->email }}</div>
            </div>
            <div class="card">
                <div class="eyebrow">Payment</div>
                <div>Cash on delivery</div>
            </div>
        </div>

        <table>
            <thead><tr><th>Item</th><th class="num">Price</th><th class="num">Qty</th><th class="num">Total</th></tr></thead>
            <tbody>
                @foreach ($order->items as $item)
                    <tr>
                        <td class="item">{{ $item->product_name }}@if ($item->variant_label && $item->variant_label !== 'Standard') <span class="muted" style="font-weight: 500;">({{ $item->variant_label }})</span>@endif</td>
                        <td class="num">{{ \App\Support\Money::format($item->unit_price_minor) }}</td>
                        <td class="num">{{ $item->quantity }}</td>
                        <td class="num">{{ \App\Support\Money::format($item->total_price_minor) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <table class="totals">
            <tr><td class="muted">Subtotal</td><td class="num">{{ \App\Support\Money::format($order->subtotal_minor) }}</td></tr>
            <tr><td class="muted">Delivery</td><td class="num">{{ \App\Support\Money::format($order->shipping_fee_minor) }}</td></tr>
            <tr class="grand"><td>Total</td><td class="num">{{ \App\Support\Money::format($order->total_minor) }}</td></tr>
        </table>

        <div class="thanks">
            <strong>Thank you for your order.</strong>
        </div>
    </div>
</div>
</body>
</html>
