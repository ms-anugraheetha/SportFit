@props(['items', 'kind' => 'count', 'empty' => 'Nothing to show for this period.'])
@php
    $items = array_values($items);
    $max = $items ? max(array_column($items, 'value')) : 0;
    $fmt = fn ($v) => $kind === 'money' ? \App\Support\Money::format((int) $v, false).' KWD' : number_format((int) $v);
@endphp
@if ($max <= 0)
    <p class="py-6 text-center text-sm text-gray-500">{{ $empty }}</p>
@else
    <ul class="space-y-3">
        @foreach ($items as $item)
            <li>
                <div class="flex items-baseline justify-between gap-3 text-sm">
                    @if (! empty($item['href']))<a class="adm-link truncate" href="{{ $item['href'] }}">{{ $item['label'] }}</a>@else<span class="truncate">{{ $item['label'] }}</span>@endif
                    <span class="font-semibold tabular-nums whitespace-nowrap">{{ $fmt($item['value']) }}@isset($item['note'])<span class="font-normal text-gray-400"> · {{ $item['note'] }}</span>@endisset</span>
                </div>
                <div class="mt-1 h-1.5 rounded-full bg-sand" aria-hidden="true">
                    <div class="h-full rounded-full {{ $item['color'] ?? 'bg-ink' }}" style="width: {{ $item['value'] > 0 ? max(2, round($item['value'] / $max * 100)) : 0 }}%"></div>
                </div>
            </li>
        @endforeach
    </ul>
@endif
