@props(['series', 'title', 'kind' => 'count', 'color' => '#0B0B0C', 'note' => null])
{{--
    Responsive line chart drawn as inline SVG: no chart library, no extra request.
    $series: list of ['label' => x label, 'tip' => tooltip heading (optional), 'value' => int]. Money values are fils.
    Axis labels are HTML so they stay readable on phones (SVG text would shrink with the viewBox).
    Hover, touch and the arrow keys show a tooltip; a hidden table carries the same numbers for screen readers.
--}}
@php
    $items = array_values($series);
    $n = count($items);
    $max = $n ? max(array_column($items, 'value')) : 0;
    $trim = fn ($s) => str_contains($s, '.') ? rtrim(rtrim($s, '0'), '.') : $s;
    $full = fn ($v) => $kind === 'money' ? \App\Support\Money::format((int) $v, false).' KWD' : number_format((int) $v);
    $axis = function ($v) use ($kind, $trim) {
        if ($kind !== 'money') { return number_format((int) $v); }
        $k = $v / 1000;
        return $k >= 1000 ? $trim(number_format($k / 1000, 1)).'k' : $trim(number_format($k, $k < 10 ? 2 : 0, '.', ''));
    };
    $top = 0;
    if ($max > 0) {
        $pow = 10 ** floor(log10($max));
        foreach ([1, 1.5, 2, 2.5, 3, 4, 5, 6, 8, 10] as $m) { if ($m * $pow >= $max) { $top = $m * $pow; break; } }
        if ($kind !== 'money' && $top < 4) { $top = 4; }   // whole-number ticks for small order counts
    }
    $id = 'line-'.\Illuminate\Support\Str::random(6);
    $xs = fn ($i) => $n > 1 ? round($i / ($n - 1) * 100, 3) : 50;
    $ys = fn ($v) => $top > 0 ? round(100 - $v / $top * 100, 3) : 100;
    $line = collect($items)->map(fn ($it, $i) => $xs($i).','.$ys($it['value']))->implode(' ');
    $labelStep = max(1, (int) ceil($n / 6));
    $tip = collect($items)->map(fn ($it, $i) => [
        'x' => $xs($i), 'y' => $ys($it['value']),
        'text' => ($it['tip'] ?? $it['label']).': '.$full($it['value']),
    ])->all();
    $best = $max > 0 ? collect($items)->sortByDesc('value')->first() : null;
@endphp
<figure class="m-0" dir="ltr">
    @if ($max <= 0)
        <p class="py-10 text-center text-sm text-gray-500">{{ $kind === 'money' ? 'No sales in this period.' : 'No orders in this period.' }}</p>
    @else
        <div class="rounded-md focus:outline-none focus-visible:ring-2 focus-visible:ring-brand/50" tabindex="0" role="group"
             aria-label="{{ $title }}. Use the left and right arrow keys to read each value."
             x-data="{ i: null, pts: {{ \Illuminate\Support\Js::from($tip) }},
                 move(e) { const r = $refs.plot.getBoundingClientRect(); if (!r.width) return; this.i = Math.max(0, Math.min(this.pts.length - 1, Math.round((e.clientX - r.left) / r.width * (this.pts.length - 1)))); },
                 key(e) { const last = this.pts.length - 1;
                     if (e.key === 'ArrowRight') { this.i = this.i === null ? 0 : Math.min(last, this.i + 1); }
                     else if (e.key === 'ArrowLeft') { this.i = this.i === null ? last : Math.max(0, this.i - 1); }
                     else if (e.key === 'Escape') { this.i = null; } else { return; }
                     e.preventDefault(); },
                 tipStyle() { const p = this.pts[this.i].x; return 'left:' + p + '%;transform:translateX(' + (p < 18 ? '0%' : (p > 82 ? '-100%' : '-50%')) + ')'; } }"
             @keydown="key($event)" @blur="i = null">
            <div class="relative ms-11 my-3 h-44 sm:h-56" x-ref="plot">
                <svg viewBox="0 0 100 100" preserveAspectRatio="none" class="absolute inset-0 h-full w-full overflow-visible" aria-hidden="true" focusable="false">
                    @foreach ([0, 50, 100] as $gy)
                        <line x1="0" x2="100" y1="{{ $gy }}" y2="{{ $gy }}" stroke="#0b0b0c" stroke-opacity="{{ $gy === 100 ? '0.2' : '0.08' }}" stroke-width="1" vector-effect="non-scaling-stroke" @if ($gy !== 100) stroke-dasharray="3 3" @endif />
                    @endforeach
                    @if ($n > 1)
                        <polygon points="0,100 {{ $line }} 100,100" fill="{{ $color }}" fill-opacity="0.08" />
                        <polyline points="{{ $line }}" fill="none" stroke="{{ $color }}" stroke-width="2.25" stroke-linejoin="round" stroke-linecap="round" vector-effect="non-scaling-stroke" />
                    @endif
                </svg>
                @foreach ([0 => $top, 50 => $top / 2, 100 => 0] as $gy => $gv)
                    <span class="absolute -start-11 w-9 -translate-y-1/2 text-end text-[11px] leading-none tabular-nums text-gray-500" style="top: {{ $gy }}%">{{ $axis($gv) }}</span>
                @endforeach
                @if ($n <= 31)
                    @foreach ($items as $i => $it)
                        <span class="absolute size-1.5 -translate-x-1/2 -translate-y-1/2 rounded-full" style="left: {{ $xs($i) }}%; top: {{ $ys($it['value']) }}%; background: {{ $color }}" aria-hidden="true"></span>
                    @endforeach
                @endif
                <div class="absolute inset-0 touch-pan-y" @pointermove="move($event)" @pointerdown="move($event)" @pointerleave="i = null" aria-hidden="true"></div>
                <template x-if="i !== null">
                    <div class="pointer-events-none absolute inset-0" aria-hidden="true">
                        <div class="absolute inset-y-0 w-px bg-ink/20" :style="'left:' + pts[i].x + '%'"></div>
                        <div class="absolute size-3 -translate-x-1/2 -translate-y-1/2 rounded-full ring-2 ring-white" style="background: {{ $color }}" :style="'left:' + pts[i].x + '%;top:' + pts[i].y + '%'"></div>
                        <div class="absolute -top-9 z-10 rounded-md bg-ink px-2 py-1 text-xs text-white shadow whitespace-nowrap tabular-nums" :style="tipStyle()" x-text="pts[i].text"></div>
                    </div>
                </template>
            </div>
            <div class="relative ms-11 h-4" aria-hidden="true">
                @foreach ($items as $i => $it)
                    @if ($i % $labelStep === 0)
                        <span class="absolute text-[11px] leading-none text-gray-500 whitespace-nowrap {{ $i === 0 ? '' : '-translate-x-1/2' }}" style="left: {{ $xs($i) }}%">{{ $it['label'] }}</span>
                    @endif
                @endforeach
            </div>
            <p class="sr-only" aria-live="polite" x-text="i === null ? '' : pts[i].text"></p>
        </div>
        <figcaption class="mt-2 text-xs text-gray-500">
            Highest: <strong class="tabular-nums">{{ $full($best['value']) }}</strong> ({{ $best['tip'] ?? $best['label'] }}).
            @if ($kind === 'money') Axis in KWD. @endif {{ $note }}
        </figcaption>
        <table class="sr-only">
            <caption>{{ $title }}</caption>
            <thead><tr><th scope="col">Period</th><th scope="col">{{ $kind === 'money' ? 'Revenue' : 'Orders' }}</th></tr></thead>
            <tbody>@foreach ($items as $it)<tr><th scope="row">{{ $it['tip'] ?? $it['label'] }}</th><td>{{ $full($it['value']) }}</td></tr>@endforeach</tbody>
        </table>
    @endif
</figure>
