<div dir="{{ in_array(app()->getLocale(), config('sportfit.rtl_locales'), true) ? 'rtl' : 'ltr' }}" style="font-family:Arial,sans-serif;color:#111827">
    <h2>{{ __('Thank you for your order!') }}</h2>
    <p>{{ __('Your order :number has been received and confirmed.', ['number' => $order->order_number]) }}</p>
    @include('emails._summary')
    <p><a href="{{ route('orders.show', ['locale' => $order->locale, 'token' => $order->access_token]) }}">{{ __('View your order') }}</a></p>
</div>
