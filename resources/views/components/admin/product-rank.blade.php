@props(['rows', 'showRevenue' => false, 'empty' => 'No sales in this period.'])
{{-- Ranked products: thumbnail, name, units sold, optional revenue and a bar relative to the best seller. $rows: objects with name, href, image, units, revenue. --}}
@php $max = count($rows) ? max(array_map(fn ($r) => $r['units'], $rows)) : 0; @endphp
@if ($max <= 0)
    <p class="py-6 text-center text-sm text-gray-500">{{ $empty }}</p>
@else
    <ol class="divide-y divide-ink/5">
        @foreach ($rows as $r)
            <li class="flex items-center gap-3 py-2.5">
                <span class="w-4 shrink-0 text-xs font-semibold tabular-nums text-gray-400">{{ $loop->iteration }}</span>
                @if (! empty($r['image']))
                    <img src="{{ $r['image'] }}" alt="" width="44" height="44" loading="lazy" class="size-11 shrink-0 rounded-md border border-ink/10 bg-sand object-cover">
                @else
                    <span class="grid size-11 shrink-0 place-items-center rounded-md border border-ink/10 bg-sand text-gray-400" aria-hidden="true"><x-icon name="box" class="h-5 w-5" /></span>
                @endif
                <div class="min-w-0 flex-1">
                    @if (! empty($r['href']))<a class="adm-link block truncate text-sm font-medium" href="{{ $r['href'] }}">{{ $r['name'] }}</a>@else<span class="block truncate text-sm font-medium">{{ $r['name'] }}</span>@endif
                    <div class="mt-1.5 h-1.5 rounded-full bg-sand" aria-hidden="true"><div class="h-full rounded-full bg-brand" style="width: {{ max(3, round($r['units'] / $max * 100)) }}%"></div></div>
                </div>
                <div class="shrink-0 text-end tabular-nums">
                    <div class="text-sm font-semibold">{{ number_format($r['units']) }} <span class="text-xs font-normal text-gray-500">sold</span></div>
                    @if ($showRevenue)<div class="text-xs text-gray-500">{{ \App\Support\Money::format($r['revenue']) }}</div>@endif
                </div>
            </li>
        @endforeach
    </ol>
@endif
