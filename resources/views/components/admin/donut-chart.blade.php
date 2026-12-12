@props(['items', 'title', 'centreLabel' => 'orders', 'empty' => 'Nothing to show for this period.'])
{{--
    Donut chart as inline SVG plus a legend that carries the exact numbers (colour is never the only cue).
    $items: list of ['label' => string, 'value' => int, 'color' => '#hex'].
--}}
@php
    $items = array_values($items);
    $total = array_sum(array_column($items, 'value'));
    $r = 15.9155;   // circumference of 100, so a segment's length equals its percentage
    $offset = 25;   // start at twelve o'clock
@endphp
<figure class="m-0">
    @if ($total <= 0)
        <p class="py-8 text-center text-sm text-gray-500">{{ $empty }}</p>
    @else
        <div class="flex flex-col items-center gap-5 sm:flex-row">
            <svg viewBox="0 0 42 42" role="img" aria-label="{{ $title }}. Total {{ number_format($total) }} {{ $centreLabel }}." class="size-44 shrink-0">
                <circle cx="21" cy="21" r="{{ $r }}" fill="none" stroke="#F2F0EE" stroke-width="6" />
                @foreach ($items as $it)
                    @if ($it['value'] > 0)
                        @php $pct = $it['value'] / $total * 100; @endphp
                        <circle cx="21" cy="21" r="{{ $r }}" fill="none" stroke="{{ $it['color'] }}" stroke-width="6"
                                stroke-dasharray="{{ round($pct, 3) }} {{ round(100 - $pct, 3) }}" stroke-dashoffset="{{ round($offset, 3) }}">
                            <title>{{ $it['label'] }}: {{ number_format($it['value']) }} ({{ round($pct) }}%)</title>
                        </circle>
                        @php $offset -= $pct; @endphp
                    @endif
                @endforeach
                <text x="21" y="21.6" text-anchor="middle" font-size="7" font-weight="700" fill="#0B0B0C">{{ number_format($total) }}</text>
                <text x="21" y="27" text-anchor="middle" font-size="3" fill="#6b7280">{{ $centreLabel }}</text>
            </svg>
            <table class="w-full text-sm">
                <caption class="sr-only">{{ $title }}</caption>
                <thead class="sr-only"><tr><th scope="col">Status</th><th scope="col">Orders</th><th scope="col">Share</th></tr></thead>
                <tbody>
                    @foreach ($items as $it)
                        <tr class="border-t border-ink/5 first:border-0 {{ $it['value'] > 0 ? '' : 'text-gray-400' }}">
                            <th scope="row" class="py-1.5 pe-2 text-start font-normal"><span class="me-2 inline-block size-2.5 rounded-full align-middle" style="background: {{ $it['color'] }}" aria-hidden="true"></span>{{ $it['label'] }}</th>
                            <td class="py-1.5 text-end font-semibold tabular-nums">{{ number_format($it['value']) }}</td>
                            <td class="py-1.5 ps-2 text-end tabular-nums text-gray-500 w-12">{{ round($it['value'] / $total * 100) }}%</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</figure>
