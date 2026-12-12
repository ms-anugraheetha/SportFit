<x-store-layout :title="__('My orders')">
    <div class="max-w-3xl mx-auto px-4 py-8">
        <h1 class="text-2xl font-bold mb-6">{{ __('My orders') }}</h1>

        @forelse ($orders as $order)
            <a href="{{ route('orders.show', ['token' => $order->access_token]) }}" class="block border rounded p-4 mb-3 hover:bg-gray-50">
                <div class="flex justify-between gap-3">
                    <span class="font-semibold">{{ $order->order_number }}</span>
                    <span>{{ \App\Support\Money::format($order->total_minor) }}</span>
                </div>
                <div class="text-sm text-gray-600">{{ __($order->order_status->label()) }}
                    · {{ $order->created_at->timezone(config('sportfit.display_timezone'))->format('d M Y') }}</div>
            </a>
        @empty
            <p class="text-gray-500">{{ __('You have not placed any orders yet.') }}</p>
        @endforelse

        {{ $orders->links() }}
    </div>
</x-store-layout>
