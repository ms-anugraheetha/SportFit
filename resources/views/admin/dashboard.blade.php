@use('App\Support\Money')
@php
    // Four blocks only: To do, Sales, what sells (best sellers and categories), Latest orders. Details live on their own admin pages.
    $sold = ['today' => 'Today', '7d' => 'Last 7 days', '30d' => 'Last 30 days', '12m' => 'Last 12 months'][$period->key];
    $against = ['today' => 'vs yesterday', '7d' => 'vs previous 7 days', '30d' => 'vs previous 30 days', '12m' => 'vs previous 12 months'][$period->key];
    $canSales = $canMoney || $canOrders;

    // Only what needs doing is listed: a row with nothing waiting is left out.
    $todo = [];
    if ($canOrders) {
        $late = $exceptions['stale']['count'];
        $todo[] = ['label' => 'New orders to process', 'count' => $queues['to_process'], 'icon' => 'orders', 'href' => route('admin.orders.index', ['status' => 'confirmed']),
            'note' => $late ? $late.' waiting over '.config('sportfit.stale_order_hours').' hours' : null];
        $todo[] = ['label' => 'Orders ready to ship', 'count' => $queues['to_ship'], 'icon' => 'truck', 'href' => route('admin.orders.index', ['status' => 'processing'])];
        $todo[] = ['label' => 'Cancelled orders to refund', 'count' => $exceptions['paid_cancelled']['count'], 'icon' => 'cash', 'orders' => $exceptions['paid_cancelled']['orders']];
        $todo[] = ['label' => 'Delivered, cash not recorded', 'count' => $exceptions['cash_unrecorded']['count'], 'icon' => 'cash', 'orders' => $exceptions['cash_unrecorded']['orders']];
        $todo[] = ['label' => 'Enquiries to answer', 'count' => $enquiries['new'], 'icon' => 'mail', 'href' => route('admin.enquiries.index', ['status' => 'new'])];
        $todo[] = ['label' => 'Open quote requests', 'count' => $enquiries['quotes'], 'icon' => 'doc', 'href' => route('admin.enquiries.index', ['type' => 'quote'])];
        $todo[] = ['label' => 'Reviews to approve', 'count' => $reviews, 'icon' => 'star', 'href' => route('admin.reviews.index')];
    }
    if ($canCatalogue) {
        $todo[] = ['label' => 'Products out of stock', 'count' => $stock['out'], 'icon' => 'box', 'href' => route('admin.products.index', ['stock' => 'out'])];
        $todo[] = ['label' => 'Products low in stock', 'count' => $stock['low'], 'icon' => 'box', 'href' => route('admin.products.index', ['stock' => 'low'])];
    }
    $todo = array_filter($todo, fn ($t) => $t['count'] > 0);
@endphp
<x-admin-layout title="Dashboard" :subtitle="'Signed in as '.Auth::user()->name.' · '.Auth::user()->role->label()">
    <div class="grid grid-cols-1 items-start gap-4 lg:grid-cols-6">
        @if ($canOrders || $canCatalogue)
            <section aria-labelledby="todo" class="adm-card overflow-hidden lg:col-span-2">
                <h2 id="todo" class="px-4 pb-2 pt-4 text-lg font-bold">To do</h2>
                @if ($todo)
                    <ul class="divide-y divide-ink/5 border-t border-ink/5">
                        @foreach ($todo as $t)
                            <li>
                                @isset($t['href'])
                                    <a href="{{ $t['href'] }}" class="flex min-h-[3.25rem] items-center gap-3 px-4 py-2.5 hover:bg-sand/40">
                                @else
                                    <div class="flex min-h-[3.25rem] items-center gap-3 px-4 py-2.5">
                                @endisset
                                    <x-icon :name="$t['icon']" class="h-5 w-5 shrink-0 text-gray-500" />
                                    <span class="min-w-0 flex-1 text-sm">
                                        <span class="block font-medium">{{ $t['label'] }}</span>
                                        @if (! empty($t['note']))<span class="block text-xs text-brand-dark">{{ $t['note'] }}</span>@endif
                                        @isset($t['orders'])
                                            <span class="flex flex-wrap gap-x-3 text-xs">
                                                @foreach ($t['orders'] as $o)<a class="adm-link py-1" href="{{ route('admin.orders.show', $o->id) }}">{{ $o->order_number }}</a>@endforeach
                                                @if ($t['count'] > $t['orders']->count())<span class="py-1 text-gray-500">and {{ $t['count'] - $t['orders']->count() }} more</span>@endif
                                            </span>
                                        @endisset
                                    </span>
                                    <span class="text-lg font-extrabold tabular-nums">{{ number_format($t['count']) }}</span>
                                @isset($t['href'])
                                    <x-icon name="next" class="h-4 w-4 shrink-0 text-gray-400" /></a>
                                @else
                                    <span class="w-4 shrink-0" aria-hidden="true"></span></div>
                                @endisset
                            </li>
                        @endforeach
                    </ul>
                @else
                    <p class="flex items-center gap-2 px-4 pb-5 pt-2 text-sm text-gray-600"><x-icon name="check" class="h-5 w-5 text-green-700" />Nothing to do right now.</p>
                @endif
            </section>
        @endif

        @if ($canSales)
            <section id="sales" aria-labelledby="sales-title" class="adm-card scroll-mt-20 p-4 lg:col-span-4">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h2 id="sales-title" class="text-lg font-bold">{{ $canMoney ? 'Sales' : 'Orders' }}</h2>
                    <nav aria-label="Period" class="grid w-full grid-cols-4 gap-1 rounded-lg bg-sand p-1 sm:w-auto">
                        @foreach ($periods as $key => $label)
                            <a href="{{ route('admin.dashboard', ['period' => $key]) }}#sales" @if ($period->key === $key) aria-current="true" @endif
                               class="flex min-h-[2.75rem] items-center justify-center whitespace-nowrap rounded-md px-2 text-xs font-semibold sm:px-3 md:min-h-[2rem] {{ $period->key === $key ? 'bg-ink text-white' : 'hover:bg-white' }}">{{ $label }}</a>
                        @endforeach
                    </nav>
                </div>

                <dl class="mt-4 grid grid-cols-2 gap-x-4 gap-y-3 sm:flex sm:flex-wrap sm:gap-x-12">
                    @if ($canMoney)
                        <div class="col-span-2">
                            <dt class="text-sm text-gray-600">Revenue</dt>
                            <dd class="whitespace-nowrap text-2xl font-extrabold tabular-nums">{{ Money::format($totals['now']['revenue']) }}</dd>
                            @if ($totals['revenue_change'] !== null)<dd><x-admin.change :value="$totals['revenue_change']" :against="$against" align="start" /></dd>@endif
                        </div>
                    @endif
                    <div>
                        <dt class="text-sm text-gray-600">{{ $canMoney ? 'Orders' : 'Orders received' }}</dt>
                        <dd class="text-xl font-extrabold tabular-nums sm:text-2xl">{{ number_format($totals['now']['orders']) }}</dd>
                        @if (! $canMoney && $totals['orders_change'] !== null)<dd><x-admin.change :value="$totals['orders_change']" :against="$against" align="start" /></dd>@endif
                    </div>
                    @if ($canMoney)
                        <div>
                            <dt class="text-sm text-gray-600">Average order</dt>
                            <dd class="whitespace-nowrap text-xl font-extrabold tabular-nums sm:text-2xl">{{ $totals['now']['aov'] === null ? '—' : Money::format($totals['now']['aov']) }}</dd>
                        </div>
                    @endif
                </dl>

                <div class="mt-5 border-t border-ink/5 pt-4">
                    @isset($chartErrors['trend'])
                        <x-admin.chart-error what="The chart" />
                    @elseif ($totals['now']['orders'] === 0)
                        <p class="py-6 text-center text-sm text-gray-500">No orders in this period.</p>
                    @else
                        @php
                            $chartTitle = ($canMoney ? 'Revenue in KWD' : 'Orders').', per '.$period->bucket;
                            $line = $canMoney ? ['name' => 'Revenue', 'kind' => 'money', 'values' => array_column($trend, 'revenue')] : ['name' => 'Orders', 'kind' => 'count', 'values' => array_column($trend, 'orders')];
                        @endphp
                        <h3 class="text-sm text-gray-600">{{ $chartTitle }}</h3>
                        <x-admin.line-chart :title="$chartTitle.', '.strtolower($sold)" :labels="array_column($trend, 'label')" :series="[$line + ['color' => '#E31E3F', 'axis' => 'left', 'area' => true]]" />
                    @endisset
                </div>
            </section>
        @endif

        @if ($canCatalogue)
            {{-- The Owner sees this beside the category sales below; a Product Manager sees it beside To do. --}}
            <section aria-labelledby="best" class="adm-card p-4 {{ $canMoney ? 'lg:col-span-3' : 'lg:col-span-4' }}">
                <h2 id="best" class="text-lg font-bold">Best sellers</h2>
                <p class="mb-2 text-sm text-gray-500">{{ $sold }}</p>
                @isset($chartErrors['best'])
                    <x-admin.chart-error what="The best sellers list" />
                @else
                    <x-admin.product-rank :show-revenue="$canMoney" :rows="collect($bestSellers)->map(fn ($r) => ['name' => $r->name.($r->deleted ? ' (removed)' : ''), 'href' => $r->deleted ? null : route('admin.products.edit', $r->product_id), 'image' => $r->image, 'units' => $r->units, 'revenue' => $r->revenue])->all()" />
                @endisset
            </section>
        @endif

        @if ($canMoney)
            @php
                $salesLink = fn (array $q) => route('admin.dashboard', array_filter(['period' => $period->key] + $q)).'#by-category';
                $catItems = collect($categorySales)->map(fn ($c) => [
                    'label' => $c['name'],
                    'href' => isset($c['category_id']) ? $salesLink(['sales_by' => 'product', 'sales_cat' => $c['category_id']]) : null,
                    'value' => $c['revenue'],
                    'color' => 'bg-brand',
                ])->all();
            @endphp
            <section id="by-category" aria-labelledby="by-category-title" class="adm-card scroll-mt-20 p-4 lg:col-span-3">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h2 id="by-category-title" class="text-lg font-bold">Sales by category</h2>
                        <p class="text-sm text-gray-500">{{ $sold }}, without delivery fees</p>
                    </div>
                    <nav aria-label="Sales by" class="flex w-full gap-1 rounded-lg bg-sand p-1 sm:w-auto">
                        @foreach (\App\Services\Dashboard\SalesReport::SALES_VIEWS as $key => $label)
                            <a href="{{ $salesLink(['sales_by' => $key === 'main' ? null : $key]) }}" @if ($salesBy === $key) aria-current="true" @endif
                               class="flex min-h-[2.75rem] flex-auto items-center justify-center whitespace-nowrap rounded-md px-2 text-xs font-semibold sm:px-3 md:min-h-[2rem] {{ $salesBy === $key ? 'bg-ink text-white' : 'hover:bg-white' }}">{{ $label }}</a>
                        @endforeach
                    </nav>
                </div>
                @if ($salesCategory)
                    <p class="mt-3 text-sm">Products in {{ $salesCategory->name }}. <a class="adm-link" href="{{ $salesLink(['sales_by' => 'product']) }}">Show all products</a></p>
                @endif
                <div class="mt-4">
                    @isset($chartErrors['category'])
                        <x-admin.chart-error what="The category sales" />
                    @else
                        <x-admin.bar-list kind="money" empty="No sales in this period." :items="$catItems" />
                    @endisset
                </div>
            </section>
        @endif

        @if ($canOrders)
            <section aria-labelledby="latest" class="adm-card overflow-hidden lg:col-span-6">
                <div class="flex items-center justify-between gap-3 px-4 pt-2">
                    <h2 id="latest" class="text-lg font-bold">Latest orders</h2>
                    <a href="{{ route('admin.orders.index') }}" class="adm-link inline-flex min-h-[2.75rem] items-center text-sm">All orders</a>
                </div>
                <ul class="divide-y divide-ink/5 border-t border-ink/5">
                    @forelse ($latestOrders as $o)
                        <li>
                            <a href="{{ route('admin.orders.show', $o->id) }}" class="flex items-center justify-between gap-3 px-4 py-3 text-sm hover:bg-sand/40">
                                <span class="min-w-0">
                                    <span class="block truncate font-medium">{{ $o->shipping_full_name }}</span>
                                    <span class="block text-xs text-gray-500">{{ $o->order_number }} · {{ $o->created_at->timezone($timezone)->format('j M, H:i') }}</span>
                                </span>
                                <span class="flex shrink-0 flex-col items-end gap-1 sm:flex-row-reverse sm:items-center sm:gap-4">
                                    <span class="font-semibold tabular-nums">{{ Money::format($o->total_minor) }}</span>
                                    <x-admin.order-status :status="$o->order_status" />
                                </span>
                            </a>
                        </li>
                    @empty
                        <li class="p-6 text-center text-sm text-gray-500">No orders yet.</li>
                    @endforelse
                </ul>
            </section>
        @endif
    </div>
</x-admin-layout>
