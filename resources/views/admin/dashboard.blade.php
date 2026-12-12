<x-admin-layout title="Dashboard" :subtitle="'Signed in as '.Auth::user()->name.' · '.Auth::user()->role->label()">
    @can('manage-orders')
        <section aria-labelledby="needs-attention" class="mb-8">
            <h2 id="needs-attention" class="text-sm font-semibold uppercase tracking-wide text-gray-500 mb-3">Needs attention</h2>
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 md:gap-4">
                <x-admin.stat label="Orders to process" :value="$orderStats['to_process']" icon="orders" :tone="$orderStats['to_process'] ? 'warn' : 'default'" :href="route('admin.orders.index', ['status' => 'confirmed'])" />
                <x-admin.stat label="Ready to ship" :value="$orderStats['to_ship']" icon="box" :tone="$orderStats['to_ship'] ? 'warn' : 'default'" :href="route('admin.orders.index', ['status' => 'processing'])" />
                <x-admin.stat label="Reviews to approve" :value="$orderStats['pending_reviews']" icon="star" :href="route('admin.reviews.index')" />
                <x-admin.stat label="New enquiries" :value="$orderStats['new_enquiries']" icon="mail" :href="route('admin.enquiries.index', ['status' => 'new'])" />
            </div>
        </section>

        <section aria-labelledby="activity" class="mb-8">
            <h2 id="activity" class="text-sm font-semibold uppercase tracking-wide text-gray-500 mb-3">Orders</h2>
            <div class="grid grid-cols-2 gap-3 md:gap-4 max-w-xl mb-4">
                <x-admin.stat label="Orders today" :value="$orderStats['today']" icon="orders" hint="Cancelled not counted" />
                <x-admin.stat label="Orders this month" :value="$orderStats['month']" icon="orders" hint="Cancelled not counted" />
            </div>

            <div class="grid lg:grid-cols-3 gap-4">
                <div class="adm-card lg:col-span-2 overflow-hidden">
                    <div class="flex items-center justify-between px-4 py-3 border-b border-ink/10">
                        <h3 class="font-semibold">Recent orders</h3>
                        <a href="{{ route('admin.orders.index') }}" class="adm-link text-sm">View all</a>
                    </div>
                    <table class="adm-table table-stack">
                        <thead><tr><th>Order</th><th>Customer</th><th>Total</th><th>Status</th></tr></thead>
                        <tbody>
                            @forelse ($recentOrders as $order)
                                <tr>
                                    <td data-label="Order"><a class="adm-link" href="{{ route('admin.orders.show', $order) }}">{{ $order->order_number }}</a></td>
                                    <td data-label="Customer">{{ $order->shipping_full_name }}</td>
                                    <td data-label="Total" class="whitespace-nowrap">{{ \App\Support\Money::format($order->total_minor) }}</td>
                                    <td data-label="Status"><x-admin.order-status :status="$order->order_status" /></td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="p-6 text-center text-gray-500">No orders yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="adm-card overflow-hidden">
                    <div class="flex items-center justify-between px-4 py-3 border-b border-ink/10">
                        <h3 class="font-semibold">Latest enquiries</h3>
                        <a href="{{ route('admin.enquiries.index') }}" class="adm-link text-sm">View all</a>
                    </div>
                    <ul class="divide-y divide-ink/5">
                        @forelse ($recentEnquiries as $e)
                            <li>
                                <a href="{{ route('admin.enquiries.show', $e) }}" class="flex items-start justify-between gap-3 px-4 py-3 text-sm hover:bg-sand/40">
                                    <span class="min-w-0"><span class="adm-label truncate">{{ $e->name }}</span><span class="block text-gray-500">{{ $e->type_label }}</span></span>
                                    @if ($e->status === 'new')<span class="adm-badge adm-badge-ink shrink-0">New</span>@endif
                                </a>
                            </li>
                        @empty
                            <li class="p-6 text-center text-sm text-gray-500">No enquiries yet.</li>
                        @endforelse
                    </ul>
                </div>
            </div>
        </section>
    @endcan

    @can('manage-catalogue')
        <section aria-labelledby="catalogue">
            <h2 id="catalogue" class="text-sm font-semibold uppercase tracking-wide text-gray-500 mb-3">Catalogue</h2>
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 md:gap-4">
                <x-admin.stat label="Products" :value="$stats['products']" icon="box" :href="route('admin.products.index')" />
                <x-admin.stat label="Categories" :value="$stats['categories']" icon="tag" :href="route('admin.categories.index')" />
                <x-admin.stat label="Low-stock variations" :value="$stats['low_stock']" icon="sliders" :tone="$stats['low_stock'] ? 'warn' : 'default'" :href="route('admin.products.index', ['stock' => 'low'])" />
                <x-admin.stat label="Out-of-stock variations" :value="$stats['out_of_stock']" icon="sliders" :tone="$stats['out_of_stock'] ? 'bad' : 'default'" :href="route('admin.products.index', ['stock' => 'out'])" />
            </div>
        </section>
    @endcan
</x-admin-layout>
