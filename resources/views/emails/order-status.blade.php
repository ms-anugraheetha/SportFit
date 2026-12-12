<div dir="{{ in_array(app()->getLocale(), config('sportfit.rtl_locales'), true) ? 'rtl' : 'ltr' }}" style="font-family:Arial,sans-serif;color:#111827">
    <h2>{{ __('Order :number', ['number' => $order->order_number]) }}</h2>
    <p>{{ __('Your order status is now: :status', ['status' => __($order->order_status->label())]) }}</p>
    @if ($order->tracking_number)
        <p>{{ __('Tracking number') }}: {{ $order->tracking_number }}</p>
    @endif
    <p><a href="{{ route('orders.show', ['locale' => $order->locale, 'token' => $order->access_token]) }}">{{ __('View your order') }}</a></p>
</div>
