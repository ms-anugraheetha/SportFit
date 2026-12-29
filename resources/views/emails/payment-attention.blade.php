<div style="font-family: Arial, sans-serif; font-size: 15px; color: #111;">
    <h2>Payment needs attention</h2>
    <p>Order <strong>{{ $order->order_number }}</strong> ({{ $order->email }}), total {{ \App\Support\Money::format($order->total_minor) }}.</p>
    @if ($reason === 'paid_late')
        <p>The customer paid online after the order was cancelled because the payment time ran out. The stock was already released. Please refund the customer or re-create the order manually.</p>
    @elseif ($reason === 'paid_twice')
        <p>The customer paid online twice for this order. The order itself is fine. Please refund one of the two payments with the payment provider.</p>
    @else
        <p>The gateway reported a payment whose amount or currency is missing or does not match the order total. The payment was not accepted. Please check with the payment provider.</p>
    @endif
    <p><a href="{{ route('admin.orders.show', $order) }}">Open the order in the admin panel</a></p>
</div>
