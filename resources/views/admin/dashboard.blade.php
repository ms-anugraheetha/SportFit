@use('App\Support\Money')
@use('App\Enums\OrderStatus')
@php
    $against = ['today' => 'vs yesterday so far', 'week' => 'vs last week so far', 'month' => 'vs last month so far'];
    $periodAgainst = ['today' => 'vs yesterday so far', '7d' => 'vs previous 7 days', '30d' => 'vs previous 30 days', '12m' => 'vs previous 12 months'][$period->key];
    $section = 'text-sm font-semibold uppercase tracking-wide text-gray-500 mb-3';
    $statusHex = ['pending_payment' => '#F59E0B', 'confirmed' => '#0B0B0C', 'processing' => '#5B5B5F', 'shipped' => '#A3A3A8', 'delivered' => '#16A34A', 'cancelled' => '#E31E3F'];
    $accent = '#E31E3F';   // SportFit brand red: the single chart accent
    $isWeek = $trendRange->bucket === 'week';
@endphp
<x-admin-layout title="Dashboard" :subtitle="'Signed in as '.Auth::user()->name.' · '.Auth::user()->role->label()">
    @if ($canMoney || $canOrders)
        <x-slot name="actions">
            <nav aria-label="Reporting period" class="flex flex-wrap gap-1.5">
                @foreach ($periods as $key => $label)
                    <a href="{{ route('admin.dashboard', ['period' => $key]) }}" data-dash-nav @if ($period->key === $key) aria-current="true" @endif
                       class="adm-btn adm-btn-sm {{ $period->key === $key ? 'adm-btn-primary' : 'adm-btn-secondary' }}">{{ $label }}</a>
                @endforeach
            </nav>
        </x-slot>
    @endif

    @if ($canMoney)
        <section aria-labelledby="sales" class="mb-8">
            <h2 id="sales" class="{{ $section }}">Sales</h2>
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 md:gap-4">
                @foreach (['today' => 'Revenue today', 'week' => 'Revenue this week', 'month' => 'Revenue this month'] as $kind => $label)
                    <x-admin.metric :label="$label" :value="Money::format($toDate[$kind]['now']['revenue'])" :change="$toDate[$kind]['revenue_change']" :against="$against[$kind]" />
                @endforeach
                <x-admin.metric label="Average order value (month)" :value="$toDate['month']['now']['aov'] === null ? '—' : Money::format($toDate['month']['now']['aov'])" :change="$toDate['month']['aov_change']" against="vs last month so far" />
            </div>
        </section>
    @endif

    @if ($canOrders)
        <section aria-labelledby="orders" class="mb-8">
            <h2 id="orders" class="{{ $section }}">Orders</h2>
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 md:gap-4">
                @foreach (['today' => 'Orders today', 'week' => 'Orders this week', 'month' => 'Orders this month'] as $kind => $label)
                    <x-admin.metric :label="$label" :value="number_format($toDate[$kind]['now']['orders'])" :change="$toDate[$kind]['orders_change']" :against="$against[$kind]" />
                @endforeach
                <x-admin.metric label="Orders in progress" :value="number_format($queues['to_process'] + $queues['to_ship'])" :compare="false" hint="Confirmed + Processing" :href="route('admin.orders.index')" />
            </div>
        </section>
    @endif

    @if ($canMoney || $canOrders || $canCatalogue)
        {{-- Charts reload with the period/grouping links; this wrapper shows a loading state until the new page arrives. --}}
        <div class="relative" x-data="{ loading: false }" :aria-busy="loading"
             @click.window="if ($event.target.closest('[data-dash-nav]') && !($event.ctrlKey || $event.metaKey || $event.shiftKey || $event.altKey) && $event.button === 0) loading = true"
             @pageshow.window="loading = false">
            <div x-show="loading" style="display: none" role="status" class="absolute inset-0 z-20 grid place-items-center rounded-2xl bg-white/70">
                <span class="adm-badge adm-badge-ink">Loading charts…</span>
            </div>

            @if ($canMoney || $canOrders)
                @php
                    $labels = collect($trend)->pluck('label')->values()->all();
                    $tips = collect($labels)->map(fn ($l) => ($isWeek ? 'Week of ' : '').$l)->all();
                    $prev = array_values($trendPrev);
                    $showPrev = count($prev) > 0 && count($prev) === count($trend);
                    $prevLabels = collect($prev)->pluck('label')->all();
                    $groupNote = [
                        'week' => 'Weeks start on '.[0 => 'Sunday', 1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday', 6 => 'Saturday'][(int) config('sportfit.week_starts_on', 0)].'; the first week may be partial. The previous-period line is shown for hourly and daily views.',
                        'month' => 'The first and last months may be partial. The previous-period line is shown for hourly and daily views.',
                    ][$trendRange->bucket] ?? null;
                    $series = [];
                    if ($canMoney) {
                        if ($showPrev) { $series[] = ['name' => 'Previous period', 'color' => $accent, 'kind' => 'money', 'axis' => 'left', 'previous' => true, 'values' => array_column($prev, 'revenue'), 'tips' => $prevLabels]; }
                        $series[] = ['name' => 'Revenue', 'color' => $accent, 'kind' => 'money', 'axis' => 'left', 'area' => true, 'values' => array_column($trend, 'revenue')];
                        $series[] = ['name' => 'Orders', 'color' => '#0B0B0C', 'kind' => 'count', 'axis' => 'right', 'values' => array_column($trend, 'orders')];
                    } else {
                        if ($showPrev) { $series[] = ['name' => 'Previous period', 'color' => $accent, 'kind' => 'count', 'axis' => 'left', 'previous' => true, 'values' => array_column($prev, 'orders'), 'tips' => $prevLabels]; }
                        $series[] = ['name' => 'Orders', 'color' => $accent, 'kind' => 'count', 'axis' => 'left', 'area' => true, 'values' => array_column($trend, 'orders')];
                    }
                @endphp
                <div class="flex flex-wrap items-baseline justify-between gap-2 mb-3">
                    <h2 id="analytics" class="text-sm font-semibold uppercase tracking-wide text-gray-500">Trends · {{ $period->title() }}</h2>
                    <p class="text-xs text-gray-500">{{ $period->from->format('j M Y') }} to {{ $period->to->format('j M Y, H:i') }} ({{ $timezone }})</p>
                </div>
                <section aria-labelledby="analytics" class="mb-6 grid gap-4 lg:grid-cols-3">
                    <div class="adm-card p-4 shadow-sm {{ $canOrders ? 'lg:col-span-2' : 'lg:col-span-3' }}">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div class="flex flex-wrap gap-x-8 gap-y-2">
                                @if ($canMoney)
                                    <div>
                                        <h3 class="text-sm text-gray-600">Revenue</h3>
                                        <p class="text-xl font-extrabold tabular-nums">{{ Money::format($periodTotals['now']['revenue']) }}</p>
                                        <x-admin.change :value="$periodTotals['revenue_change']" :against="$periodAgainst" align="start" />
                                    </div>
                                @endif
                                <div>
                                    <h3 class="text-sm text-gray-600">Orders</h3>
                                    <p class="text-xl font-extrabold tabular-nums">{{ number_format($periodTotals['now']['orders']) }}</p>
                                    <x-admin.change :value="$periodTotals['orders_change']" :against="$periodAgainst" align="start" />
                                </div>
                            </div>
                            @if (count($period->allowedGroups()) > 1)
                                <nav aria-label="Chart grouping" class="flex gap-1">
                                    @foreach ($period->allowedGroups() as $g)
                                        <a href="{{ route('admin.dashboard', ['period' => $period->key, 'group' => $g]) }}" data-dash-nav @if ($trendRange->bucket === $g) aria-current="true" @endif
                                           class="adm-btn adm-btn-sm {{ $trendRange->bucket === $g ? 'adm-btn-primary' : 'adm-btn-secondary' }}">{{ \App\Support\Dashboard\DateRange::GROUP_LABELS[$g] }}</a>
                                    @endforeach
                                </nav>
                            @endif
                        </div>
                        <div class="mt-4">
                            @isset($chartErrors['trend'])
                                <x-admin.chart-error what="The trend chart" />
                            @else
                                <x-admin.line-chart :labels="$labels" :tips="$tips" :series="$series" :note="$groupNote" :title="($canMoney ? 'Revenue and orders, ' : 'Orders, ').$period->title().', '.strtolower(\App\Support\Dashboard\DateRange::GROUP_LABELS[$trendRange->bucket])" />
                            @endisset
                        </div>
                    </div>

                    @if ($canOrders)
                        <div class="adm-card p-4 shadow-sm">
                            <h2 id="mix" class="font-semibold">Order status · {{ $period->title() }}</h2>
                            <p class="text-xs text-gray-500 mb-3">All orders placed in the period, including cancelled and unpaid.</p>
                            @isset($chartErrors['status'])
                                <x-admin.chart-error what="The status chart" />
                            @else
                                <x-admin.donut-chart title="Orders by status" empty="No orders placed in this period." :items="collect($statusMix)->map(fn ($n, $s) => ['label' => OrderStatus::from($s)->label(), 'value' => $n, 'color' => $statusHex[$s]])->values()->all()" />
                            @endisset
                        </div>
                    @endif
                </section>
            @endif

            @if ($canCatalogue || $canMoney)
                <section aria-labelledby="products" class="mb-8 grid gap-4 {{ $canCatalogue && $canMoney ? 'lg:grid-cols-2' : '' }}">
                    @if ($canCatalogue)
                        <div class="adm-card p-4 shadow-sm">
                            <h2 id="products" class="font-semibold">Top-selling products</h2>
                            <p class="text-xs text-gray-500 mb-2">Top 5 by units sold, {{ strtolower($period->title()) }}.</p>
                            @isset($chartErrors['best'])
                                <x-admin.chart-error what="The top-sellers list" />
                            @else
                                <x-admin.product-rank :show-revenue="$canMoney" :rows="collect($bestSellers)->map(fn ($r) => ['name' => $r->name.($r->deleted ? ' (removed)' : ''), 'href' => $r->deleted ? null : route('admin.products.edit', $r->product_id), 'image' => $r->image, 'units' => $r->units, 'revenue' => $r->revenue])->all()" />
                            @endisset
                        </div>
                    @endif
                    @if ($canMoney)
                        <div class="adm-card p-4 shadow-sm">
                            @php
                                $salesLink = fn (array $q) => route('admin.dashboard', array_filter(['period' => $period->key, 'group' => request('group')] + $q));
                            @endphp
                            <div class="flex flex-wrap items-start justify-between gap-2">
                                <h2 class="font-semibold">Revenue by category · {{ $period->title() }}</h2>
                                <nav aria-label="Revenue by" class="flex gap-1">
                                    @foreach (\App\Services\Dashboard\SalesReport::SALES_VIEWS as $key => $label)
                                        <a href="{{ $salesLink(['sales_by' => $key === 'main' ? null : $key]) }}" @if ($salesBy === $key) aria-current="true" @endif
                                           class="rounded px-2 py-1 text-xs font-semibold {{ $salesBy === $key ? 'bg-ink text-white' : 'bg-sand hover:bg-gray-200' }}">{{ $label }}</a>
                                    @endforeach
                                </nav>
                            </div>
                            <p class="text-xs text-gray-500 mb-3 mt-1">
                                Item totals without delivery, top 8.
                                @if ($salesBy === 'main') Subcategory sales count in their main category. Pick a category to see its products.
                                @elseif ($salesBy === 'sub') Pick a subcategory to see its products.
                                @elseif ($salesCategory) Products in {{ $salesCategory->name }}{{ $salesCategory->parent_id === null ? ' and its subcategories' : '' }}. <a class="adm-link" href="{{ $salesLink(['sales_by' => 'product']) }}">Show all products</a>
                                @else All products.
                                @endif
                            </p>
                            @isset($chartErrors['category'])
                                <x-admin.chart-error what="The category chart" />
                            @else
                                @php
                                    $catTotal = array_sum(array_column($categorySales, 'revenue'));
                                    $catItems = collect($categorySales)->map(fn ($c) => [
                                        'label' => $c['name'],
                                        'href' => isset($c['category_id']) ? $salesLink(['sales_by' => 'product', 'sales_cat' => $c['category_id']]) : null,
                                        'value' => $c['revenue'],
                                        'note' => $c['units'].' units · '.($catTotal > 0 ? round($c['revenue'] / $catTotal * 100) : 0).'%',
                                        'color' => 'bg-brand',
                                    ])->all();
                                @endphp
                                <x-admin.bar-list kind="money" empty="No sales in this period." :items="$catItems" />
                            @endisset
                        </div>
                    @endif
                </section>
            @endif
        </div>
    @endif

    @if ($canOrders)
        <section aria-labelledby="actions-title" class="mb-8">
            <h2 id="actions-title" class="{{ $section }}">Needs attention</h2>
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 md:gap-4">
                <x-admin.stat label="Orders to process" hint="Confirmed" :value="$queues['to_process']" icon="orders" :tone="$queues['to_process'] ? 'warn' : 'default'" :href="route('admin.orders.index', ['status' => 'confirmed'])" />
                <x-admin.stat label="Ready to ship" hint="Processing" :value="$queues['to_ship']" icon="box" :tone="$queues['to_ship'] ? 'warn' : 'default'" :href="route('admin.orders.index', ['status' => 'processing'])" />
                <x-admin.stat label="Awaiting online payment" :value="$queues['awaiting_payment']" icon="lock" :href="route('admin.orders.index', ['status' => 'pending_payment'])" />
                <x-admin.stat label="Reviews to approve" :value="$reviews" icon="star" :tone="$reviews ? 'warn' : 'default'" :href="route('admin.reviews.index')" />
                <x-admin.stat label="New enquiries" :value="$enquiries['new']" icon="mail" :tone="$enquiries['new'] ? 'warn' : 'default'" :href="route('admin.enquiries.index', ['status' => 'new'])" />
                @if ($enquiries['quotes'] || \App\Models\Setting::quotesEnabled())<x-admin.stat label="Open quote requests" hint="New or contacted" :value="$enquiries['quotes']" icon="doc" :href="route('admin.enquiries.index', ['type' => 'quote'])" />@endif
                @if ($canCatalogue)
                    <x-admin.stat label="Low-stock products" :value="$stock['low']" icon="sliders" :tone="$stock['low'] ? 'warn' : 'default'" :href="route('admin.products.index', ['stock' => 'low'])" />
                    <x-admin.stat label="Out-of-stock products" :value="$stock['out']" icon="sliders" :tone="$stock['out'] ? 'bad' : 'default'" :href="route('admin.products.index', ['stock' => 'out'])" />
                @endif
            </div>

            @php
                $exceptionRows = [
                    'paid_cancelled' => ['Paid but cancelled: refund due', 'The customer paid online and the order was cancelled. Refunds are handled manually.'],
                    'cash_unrecorded' => ['Delivered, cash not recorded', 'Cash-on-delivery orders delivered without the cash being marked as received.'],
                    'stale' => ['Confirmed for over '.config('sportfit.stale_order_hours').' hours', 'Confirmed orders that have not been moved to Processing.'],
                ];
            @endphp
            @if (collect($exceptions)->sum('count') > 0)
                <div class="adm-card mt-4 divide-y divide-ink/10" role="region" aria-label="Order exceptions">
                    @foreach ($exceptionRows as $key => [$title, $help])
                        @if ($exceptions[$key]['count'] > 0)
                            <div class="p-4">
                                <div class="flex items-center justify-between gap-3">
                                    <h3 class="font-semibold text-sm">{{ $title }} <span class="adm-badge adm-badge-bad ms-1">{{ $exceptions[$key]['count'] }}</span></h3>
                                </div>
                                <p class="text-xs text-gray-500 mt-0.5">{{ $help }}</p>
                                <ul class="mt-2 flex flex-wrap gap-2 text-sm">
                                    @foreach ($exceptions[$key]['orders'] as $o)
                                        <li><a class="adm-link" href="{{ route('admin.orders.show', $o->id) }}">{{ $o->order_number }}</a></li>
                                    @endforeach
                                    @if ($exceptions[$key]['count'] > $exceptions[$key]['orders']->count())<li class="text-gray-500">and {{ $exceptions[$key]['count'] - $exceptions[$key]['orders']->count() }} more</li>@endif
                                </ul>
                            </div>
                        @endif
                    @endforeach
                </div>
            @endif
        </section>
    @endif

    @if ($canCatalogue)
        <section aria-labelledby="inventory" class="mb-8">
            <h2 id="inventory" class="{{ $section }}">Inventory · {{ $period->title() }}</h2>
            <div class="grid lg:grid-cols-2 gap-4">
                <div class="adm-card p-4">
                    <h3 class="font-semibold">Stock alerts</h3>
                    <p class="text-xs text-gray-500 mb-2">Available = stock minus reserved.</p>
                    @if ($stock['out'] + $stock['low'] === 0)
                        <p class="py-4 text-center text-sm text-gray-500">No stock problems.</p>
                    @endif
                    @if ($stock['out'] > 0)
                        <h4 class="mt-2 text-xs font-semibold uppercase text-brand-dark">Out of stock ({{ $stock['out'] }})</h4>
                        <ul class="mt-1 text-sm divide-y divide-ink/5">
                            @foreach ($stock['out_products'] as $p)<li><a class="flex py-1.5 adm-link" href="{{ route('admin.products.edit', $p->id) }}">{{ $p->name }}</a></li>@endforeach
                        </ul>
                    @endif
                    @if ($stock['low'] > 0)
                        <h4 class="mt-3 text-xs font-semibold uppercase text-amber-700">Low stock ({{ $stock['low'] }})</h4>
                        <ul class="mt-1 text-sm divide-y divide-ink/5">
                            @foreach ($stock['low_products'] as $p)<li class="flex items-center justify-between gap-3 py-1.5"><a class="adm-link truncate" href="{{ route('admin.products.edit', $p->id) }}">{{ $p->name }}</a><span class="text-gray-500 whitespace-nowrap">{{ $p->lowest_available }} left</span></li>@endforeach
                        </ul>
                    @endif
                </div>

                <div class="adm-card p-4">
                    <h3 class="font-semibold">No sales in this period <span class="adm-badge adm-badge-muted ms-1">{{ $unsold['count'] }}</span></h3>
                    <p class="text-xs text-gray-500 mb-2">Visible products listed before the period began.</p>
                    @forelse ($unsold['products'] as $p)
                        <a class="flex py-1.5 text-sm adm-link border-t border-ink/5 first:border-0" href="{{ route('admin.products.edit', $p->id) }}">{{ $p->name }}</a>
                    @empty
                        <p class="py-4 text-center text-sm text-gray-500">Every listed product sold at least once.</p>
                    @endforelse
                    @if ($unsold['count'] > $unsold['products']->count())<p class="mt-2 text-xs text-gray-500">and {{ $unsold['count'] - $unsold['products']->count() }} more. <a class="adm-link" href="{{ route('admin.products.index') }}">All products</a></p>@endif
                </div>
            </div>
        </section>
    @endif

    @if ($canCustomers)
        <section aria-labelledby="customers" class="mb-8">
            <h2 id="customers" class="{{ $section }}">Customers · {{ $period->title() }}</h2>
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 md:gap-4">
                <x-admin.metric label="Buyers" :value="number_format($customerSummary['buyers'])" :compare="false" hint="Distinct emails with an order" />
                <x-admin.metric label="New buyers" :value="number_format($customerSummary['new'])" :compare="false" hint="First order in this period" />
                <x-admin.metric label="Returning buyers" :value="number_format($customerSummary['returning'])" :compare="false" :hint="$customerSummary['repeat_rate'] === null ? 'No buyers yet' : $customerSummary['repeat_rate'].'% of buyers'" />
                <x-admin.metric label="New accounts" :value="number_format($customerSummary['accounts'])" :change="\App\Services\Dashboard\SalesReport::change($customerSummary['accounts'], $customerSummary['accounts_before'])" :against="$periodAgainst" :href="route('admin.customers.index')" />
            </div>
            @if ($canMoney)
                <div class="adm-card mt-4 overflow-hidden">
                    <h3 class="font-semibold px-4 pt-4">Top buyers</h3>
                    <table class="adm-table table-stack">
                        <thead><tr><th>Customer</th><th>Orders</th><th>Spent</th></tr></thead>
                        <tbody>
                            @forelse ($topBuyers as $b)
                                <tr>
                                    <td data-label="Customer">{{ $b->name ?: '—' }}<div class="text-xs text-gray-500" dir="ltr">{{ $b->email }}</div></td>
                                    <td data-label="Orders">{{ $b->orders }}</td>
                                    <td data-label="Spent" class="whitespace-nowrap">{{ Money::format($b->spent) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="p-6 text-center text-gray-500">No purchases in this period.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    @endif

    @if ($canOrders)
        <section aria-labelledby="activity" class="mb-4">
            <h2 id="activity" class="{{ $section }}">Recent activity</h2>
            <div class="adm-card">
                <ul class="divide-y divide-ink/5">
                    @forelse ($activity as $event)
                        <li>
                            <a href="{{ $event['url'] }}" class="flex items-start justify-between gap-3 px-4 py-3 text-sm hover:bg-sand/40">
                                <span>{{ $event['text'] }}</span>
                                <time class="shrink-0 text-xs text-gray-400" datetime="{{ $event['at']->toIso8601String() }}">{{ $event['at']->timezone($timezone)->format('j M, H:i') }}</time>
                            </a>
                        </li>
                    @empty
                        <li class="p-6 text-center text-sm text-gray-500">Nothing has happened yet.</li>
                    @endforelse
                </ul>
            </div>
            <p class="mt-2 text-xs text-gray-500">Built from orders, status changes, payments, reviews and enquiries. Changes to products, prices, stock and settings are not recorded, so they do not appear here.</p>
        </section>
    @endif
</x-admin-layout>
