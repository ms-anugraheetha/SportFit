@php
    // Same grouping as the order page: block, street and building on one line, then area and governorate.
    $street = collect([
        $order->shipping_block ? 'Block '.$order->shipping_block : null,
        $order->shipping_address_line_1,
        $order->shipping_address_line_2,
    ])->filter()->implode(', ');
    $place = collect([$order->shipping_city, $order->shipping_state])->filter()->unique()->implode(', ');
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    @include('partials.favicons')
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Invoice {{ $order->order_number }}</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=montserrat:400,500,600,700,800&display=swap" rel="stylesheet" />
    @vite('resources/js/app.js')
    <style>
        /* A plain white sheet: ink text, grey labels, thin lines. The logo carries the brand red (#E31E3F). */
        * { box-sizing: border-box; }
        body { font-family: Montserrat, "Helvetica Neue", Arial, sans-serif; color: #0B0B0C; background: #F2F0EE; margin: 0; padding: 32px 16px; font-size: 13px; line-height: 1.6; font-variant-numeric: tabular-nums; }
        .sheet { max-width: 800px; margin: 0 auto; background: #fff; padding: 56px; box-shadow: 0 1px 2px rgba(11,11,12,.06), 0 12px 32px rgba(11,11,12,.06); overflow-wrap: anywhere; }
        .muted { color: #626266; }
        .strong { font-weight: 600; }
        .label { font-size: 11px; font-weight: 600; color: #626266; margin: 0 0 6px; }
        .top { display: flex; justify-content: space-between; align-items: flex-start; gap: 32px; }
        .top .logo { height: 84px; width: auto; display: block; }
        .shop { text-align: right; font-size: 12px; }
        .shop .name { font-weight: 700; font-size: 14px; }
        h1 { font-size: 30px; font-weight: 700; line-height: 1.2; letter-spacing: .04em; margin: 44px 0 0; }
        .facts { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 24px; margin-top: 20px; padding: 18px 0; border-top: 1px solid #0B0B0C; border-bottom: 1px solid #dedcd9; }
        .parties { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 24px; margin-top: 24px; }
        .parties .address { grid-column: span 2; }
        table { width: 100%; border-collapse: collapse; }
        .items { margin-top: 44px; }
        .items th { text-align: left; font-size: 11px; font-weight: 600; color: #626266; border-bottom: 1px solid #0B0B0C; padding: 0 0 10px 20px; }
        .items td { border-bottom: 1px solid #dedcd9; padding: 16px 0 16px 20px; vertical-align: top; }
        .items th:first-child, .items td:first-child { padding-left: 0; }
        .items th { width: 21%; }
        .items th:first-child { width: auto; }
        .items th.qty { width: 10%; }
        .items .option { font-size: 12px; }
        .items .num, .totals .num { text-align: right; white-space: nowrap; }
        .totals { width: 320px; margin: 20px 0 0 auto; }
        .totals td { padding: 5px 0; }
        .totals .grand td { font-weight: 700; font-size: 18px; border-top: 1px solid #0B0B0C; padding-top: 14px; }
        .totals .gap td { padding: 0 0 9px; }
        .thanks { margin: 56px 0 0; font-weight: 600; }
        .actions { max-width: 800px; margin: 0 auto 16px; display: flex; justify-content: flex-end; }
        .btn { font-family: inherit; font-size: 14px; font-weight: 700; color: #fff; background: #E31E3F; border: 0; border-radius: 999px; padding: 12px 24px; min-height: 44px; cursor: pointer; }
        .btn:hover { background: #C0152F; }
        /* Phones: each item becomes two lines, name first, then quantity x price and the line total. */
        @media screen and (max-width: 600px) {
            body { padding: 12px 8px; }
            .sheet { padding: 28px 20px 32px; }
            .top { flex-direction: column; gap: 16px; }
            .top .logo { height: 68px; }
            .shop { text-align: left; }
            h1 { font-size: 24px; margin-top: 28px; }
            .facts, .parties { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px; }
            .parties > div, .parties .address { grid-column: 1 / -1; }
            .items { margin-top: 28px; border-top: 1px solid #0B0B0C; }
            .items, .items tbody { display: block; }
            .items thead { display: none; }
            .items tr { display: flex; flex-wrap: wrap; gap: 4px 6px; padding: 14px 0; border-bottom: 1px solid #dedcd9; }
            .items td { border: 0; padding: 0; }
            .items td.item { flex: 0 0 100%; }
            .items td.qty::after { content: " \00d7"; }
            .items td.amount { margin-left: auto; }
            .totals { width: 100%; }
            .thanks { margin-top: 36px; }
            .btn { width: 100%; }
        }
        /* No page margin: browsers then leave out their own date, title and web address (it holds the private
           order link). The sheet's padding is the paper margin, repeated on every page. */
        @page { margin: 0; }
        @media print {
            .actions { display: none; }
            body { background: #fff; padding: 0; }
            .sheet { box-shadow: none; max-width: none; padding: 16mm; -webkit-box-decoration-break: clone; box-decoration-break: clone; }
            tr, .top, .facts, .parties, .totals, .thanks { break-inside: avoid; }
            .totals, .thanks { break-before: avoid; }
        }
    </style>
</head>
<body>
<div class="actions"><button type="button" class="btn" data-print>Print / Save as PDF</button></div>

<div class="sheet">
    <div class="top">
        <img class="logo" src="{{ asset('images/sportfit-logo-on-light.svg') }}" alt="{{ $shop['name'] }}">
        <div class="shop">
            <div class="name">{{ $shop['name'] }}</div>
            @if ($shop['address'])<div class="muted" style="white-space: pre-line;">{{ $shop['address'] }}</div>@endif
            @if ($shop['phone'])<div class="muted">{{ $shop['phone'] }}</div>@endif
            @if ($shop['email'])<div class="muted">{{ $shop['email'] }}</div>@endif
        </div>
    </div>

    <h1>INVOICE</h1>

    <div class="facts">
        <div>
            <p class="label">Invoice number</p>
            <div class="strong">{{ $order->order_number }}</div>
        </div>
        <div>
            <p class="label">Date</p>
            <div class="strong">{{ $order->created_at->timezone(config('sportfit.display_timezone'))->format('d M Y') }}</div>
        </div>
        <div>
            <p class="label">Payment</p>
            <div class="strong">{{ $order->payment?->payment_method !== 'online' ? 'Cash on delivery' : ($order->payment->status === 'paid' ? 'Paid online' : 'Online payment') }}</div>
        </div>
    </div>

    <div class="parties">
        <div>
            <p class="label">Bill to</p>
            <div class="strong">{{ $order->shipping_full_name }}</div>
            @if ($order->shipping_phone)<div>{{ $order->shipping_phone }}</div>@endif
            <div>{{ $order->email }}</div>
        </div>
        <div class="address">
            <p class="label">Deliver to</p>
            @if ($street)<div>{{ $street }}</div>@endif
            @if ($order->shipping_landmark)<div>{{ $order->shipping_landmark }}</div>@endif
            @if ($place)<div>{{ $place }}</div>@endif
            @if ($order->shipping_country)<div>{{ $order->shipping_country }}</div>@endif
        </div>
    </div>

    <table class="items">
        <thead><tr><th>Item</th><th class="num qty">Qty</th><th class="num">Price</th><th class="num">Total</th></tr></thead>
        <tbody>
            @foreach ($order->items as $item)
                <tr>
                    <td class="item">
                        <div class="strong">{{ $item->product_name }}</div>
                        @if ($item->variant_label && $item->variant_label !== 'Standard')<div class="muted option">{{ $item->variant_label }}</div>@endif
                    </td>
                    <td class="num qty">{{ $item->quantity }}</td>
                    <td class="num">{{ \App\Support\Money::format($item->unit_price_minor) }}</td>
                    <td class="num amount">{{ \App\Support\Money::format($item->total_price_minor) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="totals">
        <tr><td class="muted">Subtotal</td><td class="num">{{ \App\Support\Money::format($order->subtotal_minor) }}</td></tr>
        <tr><td class="muted">Delivery</td><td class="num">{{ \App\Support\Money::format($order->shipping_fee_minor) }}</td></tr>
        <tr class="gap"><td colspan="2"></td></tr>
        <tr class="grand"><td>Total</td><td class="num">{{ \App\Support\Money::format($order->total_minor) }}</td></tr>
    </table>

    <p class="thanks">Thank you for your order.</p>
</div>
</body>
</html>
