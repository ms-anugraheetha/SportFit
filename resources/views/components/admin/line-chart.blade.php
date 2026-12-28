@props(['labels', 'series', 'title', 'tips' => null, 'note' => null])
{{--
    Responsive multi-series line chart drawn as inline SVG (no chart library).
    $labels: x axis labels. $tips: longer names for the tooltip heading (defaults to $labels).
    $series: list of ['name', 'color', 'kind' => money|count, 'axis' => left|right, 'values' => int[],
             optional 'area' => true, 'previous' => true (dashed, drawn underneath), 'tips' => per-value text appended in the tooltip].
    Money values are fils. Each axis has its own scale. Axis labels are HTML so they stay readable on phones.
    Hover, touch and the arrow keys show a tooltip; a hidden table carries the same numbers for screen readers.
--}}
@php
    $tips = $tips ?? $labels;
    $n = count($labels);
    $trim = fn ($s) => str_contains($s, '.') ? rtrim(rtrim($s, '0'), '.') : $s;
    $full = fn ($kind, $v) => $kind === 'money' ? \App\Support\Money::format((int) $v, false).' KWD' : number_format((int) $v);
    $axis = function ($kind, $v) use ($trim) {
        if ($kind !== 'money') { return number_format((int) $v); }
        $k = $v / 1000;
        return $k >= 1000 ? $trim(number_format($k / 1000, 1)).'k' : $trim(number_format($k, $k < 10 ? 2 : 0, '.', ''));
    };
    $nice = function ($max, $kind) {
        if ($max <= 0) { return $kind === 'money' ? 1000 : 4; }                       // empty chart: small readable scale
        if ($kind !== 'money') { return max(4, (int) (ceil($max / 4) * 4)); }          // whole-number ticks
        $pow = 10 ** floor(log10($max));
        foreach ([1, 1.5, 2, 2.5, 3, 4, 5, 6, 8, 10] as $m) { if ($m * $pow >= $max) { return $m * $pow; } }
        return $max;
    };
    $scales = [];
    foreach (['left', 'right'] as $side) {
        $on = array_values(array_filter($series, fn ($s) => $s['axis'] === $side));
        if ($on) { $scales[$side] = ['kind' => $on[0]['kind'], 'top' => $nice(max(array_map(fn ($s) => $s['values'] ? max($s['values']) : 0, $on)), $on[0]['kind'])]; }
    }
    $live = array_values(array_filter($series, fn ($s) => empty($s['previous'])));
    $empty = $n === 0 || max(array_map(fn ($s) => $s['values'] ? max($s['values']) : 0, $live)) <= 0;
    $xs = fn ($i) => $n > 1 ? round($i / ($n - 1) * 100, 3) : 50;
    $ys = fn ($s, $v) => round(100 - $v / $scales[$s['axis']]['top'] * 100, 3);
    $points = fn ($s) => collect($s['values'])->take($n)->map(fn ($v, $i) => $xs($i).','.$ys($s, $v))->implode(' ');
    $ordered = array_merge(array_filter($series, fn ($s) => ! empty($s['previous'])), array_filter($series, fn ($s) => empty($s['previous'])));
    $pts = [];
    for ($i = 0; $i < $n; $i++) {
        $rows = [];
        foreach ($live as $s) { $rows[] = ['name' => $s['name'], 'color' => $s['color'], 'y' => $ys($s, $s['values'][$i] ?? 0), 'text' => $full($s['kind'], $s['values'][$i] ?? 0)]; }
        foreach (array_filter($series, fn ($s) => ! empty($s['previous'])) as $s) {
            $rows[] = ['name' => $s['name'], 'color' => $s['color'], 'y' => $ys($s, $s['values'][$i] ?? 0), 'text' => $full($s['kind'], $s['values'][$i] ?? 0).(isset($s['tips'][$i]) ? ' ('.$s['tips'][$i].')' : '')];
        }
        $pts[] = ['x' => $xs($i), 'label' => $tips[$i] ?? $labels[$i], 'rows' => $rows];
    }
    $hasRight = isset($scales['right']);
    $labelStep = max(1, (int) ceil($n / 7));
    $first = $live[0] ?? null;
    $bestAt = $first && ! $empty ? array_search(max($first['values']), $first['values']) : null;
@endphp
<figure class="m-0" dir="ltr">
    {{-- Legend: only needed to tell several lines apart --}}
    @if (count($ordered) > 1)
    <ul class="mb-3 flex flex-wrap gap-x-5 gap-y-1 text-xs text-gray-600" aria-label="Chart legend">
        @foreach ($ordered as $s)
            <li class="flex items-center gap-2"><span class="inline-block w-5" style="border-top: 2px {{ empty($s['previous']) ? 'solid' : 'dashed' }} {{ $s['color'] }}; {{ empty($s['previous']) ? '' : 'opacity: .55' }}" aria-hidden="true"></span>{{ $s['name'] }}</li>
        @endforeach
    </ul>
    @endif
    <div class="rounded-md focus:outline-none focus-visible:ring-2 focus-visible:ring-brand/50" tabindex="0" role="group"
         aria-label="{{ $title }}. Use the left and right arrow keys to read each value."
         x-data="{ i: null, pts: {{ \Illuminate\Support\Js::from($pts) }},
             move(e) { const r = $refs.plot.getBoundingClientRect(); if (!r.width) return; this.i = Math.max(0, Math.min(this.pts.length - 1, Math.round((e.clientX - r.left) / r.width * (this.pts.length - 1)))); },
             key(e) { const last = this.pts.length - 1;
                 if (e.key === 'ArrowRight') { this.i = this.i === null ? 0 : Math.min(last, this.i + 1); }
                 else if (e.key === 'ArrowLeft') { this.i = this.i === null ? last : Math.max(0, this.i - 1); }
                 else if (e.key === 'Escape') { this.i = null; } else { return; }
                 e.preventDefault(); },
             tipStyle() { const p = this.pts[this.i].x; return p < 50 ? 'top:4px;left:calc(' + p + '% + 14px)' : 'top:4px;right:calc(' + (100 - p) + '% + 14px)'; },
             say() { if (this.i === null) return ''; const p = this.pts[this.i]; return p.label + '. ' + p.rows.map(r => r.name + ' ' + r.text).join('. '); } }"
         @keydown="key($event)" @blur="i = null">
        <div class="relative ms-11 {{ $hasRight ? 'me-11' : '' }} my-3 h-52 sm:h-64" x-ref="plot">
            <svg viewBox="0 0 100 100" preserveAspectRatio="none" class="absolute inset-0 h-full w-full overflow-visible" aria-hidden="true" focusable="false">
                @foreach ([0, 50, 100] as $gy)
                    <line x1="0" x2="100" y1="{{ $gy }}" y2="{{ $gy }}" stroke="#0b0b0c" stroke-opacity="{{ $gy === 100 ? '0.2' : '0.08' }}" stroke-width="1" vector-effect="non-scaling-stroke" @if ($gy !== 100) stroke-dasharray="3 3" @endif />
                @endforeach
                @if ($n > 1)
                    @foreach ($ordered as $s)
                        @if (! empty($s['area']))
                            <polygon points="0,100 {{ $points($s) }} 100,100" fill="{{ $s['color'] }}" fill-opacity="0.09" />
                        @endif
                        <polyline points="{{ $points($s) }}" fill="none" stroke="{{ $s['color'] }}" stroke-width="{{ empty($s['previous']) ? '2.25' : '1.5' }}" stroke-linejoin="round" stroke-linecap="round" vector-effect="non-scaling-stroke"
                                  @if (! empty($s['previous'])) stroke-dasharray="5 4" stroke-opacity="0.55" @endif />
                    @endforeach
                @endif
            </svg>
            @foreach ($scales as $side => $sc)
                @foreach ([0 => $sc['top'], 50 => $sc['top'] / 2, 100 => 0] as $gy => $gv)
                    <span class="absolute {{ $side === 'left' ? '-start-11 text-end' : '-end-11 text-start ps-1' }} w-10 -translate-y-1/2 text-[11px] leading-none tabular-nums text-gray-500" style="top: {{ $gy }}%">{{ $axis($sc['kind'], $gv) }}</span>
                @endforeach
            @endforeach
            @if ($n <= 31)
                @foreach ($live as $s)
                    @foreach (array_slice($s['values'], 0, $n) as $i => $v)
                        <span class="absolute size-1.5 -translate-x-1/2 -translate-y-1/2 rounded-full" style="left: {{ $xs($i) }}%; top: {{ $ys($s, $v) }}%; background: {{ $s['color'] }}" aria-hidden="true"></span>
                    @endforeach
                @endforeach
            @endif
            @if ($empty)
                <p class="pointer-events-none absolute inset-0 grid place-items-center text-center text-sm text-gray-500">
                    <span class="rounded-md bg-white/80 px-3 py-1">No sales or orders in this period.</span>
                </p>
            @endif
            <div class="absolute inset-0 touch-pan-y" @pointermove="move($event)" @pointerdown="move($event)" @pointerleave="i = null" aria-hidden="true"></div>
            <template x-if="i !== null">
                <div class="pointer-events-none absolute inset-0" aria-hidden="true">
                    <div class="absolute inset-y-0 w-px bg-ink/20" :style="'left:' + pts[i].x + '%'"></div>
                    <template x-for="r in pts[i].rows" :key="r.name">
                        <div class="absolute size-3 -translate-x-1/2 -translate-y-1/2 rounded-full ring-2 ring-white" :style="'left:' + pts[i].x + '%;top:' + r.y + '%;background:' + r.color"></div>
                    </template>
                    <div class="absolute z-10 min-w-40 rounded-lg bg-ink px-3 py-2 text-xs text-white shadow-lg whitespace-nowrap" :style="tipStyle()">
                        <div class="mb-1 font-semibold" x-text="pts[i].label"></div>
                        <template x-for="r in pts[i].rows" :key="r.name">
                            <div class="flex items-center gap-2 tabular-nums">
                                <span class="size-2 shrink-0 rounded-full" :style="'background:' + r.color"></span>
                                <span class="text-gray-300" x-text="r.name"></span>
                                <span class="ms-auto ps-4 font-semibold" x-text="r.text"></span>
                            </div>
                        </template>
                    </div>
                </div>
            </template>
        </div>
        <div class="relative ms-11 {{ $hasRight ? 'me-11' : '' }} h-4" aria-hidden="true">
            @foreach ($labels as $i => $label)
                @if ($i % $labelStep === 0)
                    <span class="absolute text-[11px] leading-none text-gray-500 whitespace-nowrap -translate-x-1/2" style="left: {{ $xs($i) }}%">{{ $label }}</span>
                @endif
            @endforeach
        </div>
        <p class="sr-only" aria-live="polite" x-text="say()"></p>
    </div>
    <figcaption class="mt-2 text-xs text-gray-500">
        @if ($bestAt !== null) Highest {{ strtolower($first['name']) }}: <strong class="tabular-nums">{{ $full($first['kind'], $first['values'][$bestAt]) }}</strong> ({{ $tips[$bestAt] ?? $labels[$bestAt] }}). @endif
        @if (count($ordered) > 1 && isset($scales['left']) && $scales['left']['kind'] === 'money') Money axis in KWD. @endif {{ $note }}
    </figcaption>
    <table class="sr-only">
        <caption>{{ $title }}</caption>
        <thead><tr><th scope="col">Period</th>@foreach ($ordered as $s)<th scope="col">{{ $s['name'] }}</th>@endforeach</tr></thead>
        <tbody>
            @foreach ($labels as $i => $label)
                <tr><th scope="row">{{ $tips[$i] ?? $label }}</th>@foreach ($ordered as $s)<td>{{ $full($s['kind'], $s['values'][$i] ?? 0) }}</td>@endforeach</tr>
            @endforeach
        </tbody>
    </table>
</figure>
