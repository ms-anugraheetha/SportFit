<table cellpadding="6" cellspacing="0" style="border-collapse:collapse;width:100%;max-width:560px">
    @foreach ($order->items as $item)
        <tr style="border-bottom:1px solid #e5e7eb">
            <td>{{ $item->product_name }}@if ($item->variant_label && $item->variant_label !== 'Standard') <span style="color:#6b7280">({{ $item->variant_label }})</span>@endif × {{ $item->quantity }}</td>
            <td style="text-align:end;white-space:nowrap">{{ \App\Support\Money::format($item->total_price_minor) }}</td>
        </tr>
    @endforeach
    <tr><td>{{ __('Subtotal') }}</td><td style="text-align:end">{{ \App\Support\Money::format($order->subtotal_minor) }}</td></tr>
    <tr><td>{{ __('Delivery') }}</td><td style="text-align:end">{{ \App\Support\Money::format($order->shipping_fee_minor) }}</td></tr>
    <tr><td><strong>{{ __('Total') }}</strong></td><td style="text-align:end"><strong>{{ \App\Support\Money::format($order->total_minor) }}</strong></td></tr>
</table>
<p>{{ $order->payment?->payment_method === 'online' ? __('Paid online') : __('Payment: cash on delivery') }}</p>
<p style="color:#374151">
    @foreach ($order->address_lines as $line){{ $line }}<br>@endforeach
</p>
