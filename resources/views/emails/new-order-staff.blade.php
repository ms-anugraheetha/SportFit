<div style="font-family:Arial,sans-serif;color:#111827">
    <h2>New order {{ $order->order_number }}</h2>
    <p>Customer: {{ $order->shipping_full_name }} · {{ $order->shipping_phone }} · {{ $order->email }}</p>
    @include('emails._summary')
    @if ($order->notes)<p>Notes: {{ $order->notes }}</p>@endif
</div>
