{{--
    Line chart (inline SVG).
    $labels: x labels. $series: [['label' =>, 'color' =>, 'values' => [...], 'dashed' => bool]]. $title: accessible name.
--}}
@php
    $W = 560; $H = 240; $pl = 46; $pr = 16; $pt = 16; $pb = 34;
    $all = collect($series)->pluck('values')->flatten();
    $max = max(4, (float) $all->max());
    $mag = 10 ** floor(log10($max)); $n = $max / $mag;
    $nice = ($n <= 1 ? 1 : ($n <= 2 ? 2 : ($n <= 5 ? 5 : 10))) * $mag;
    $count = count($labels);
    $xStep = ($W - $pl - $pr) / max(1, $count - 1);
    $x = fn ($i) => $count === 1 ? $pl + ($W - $pl - $pr) / 2 : $pl + $i * $xStep;
    $y = fn ($v) => $pt + ($H - $pt - $pb) * (1 - $v / $nice);
    $every = max(1, (int) ceil($count / 7));
    $fmt = fn ($v) => number_format($v, $v == floor($v) ? 0 : 1);
@endphp
<div class="chart">
    @if ($all->sum() <= 0)
        <div class="chart-empty">{{ $empty ?? 'No data yet.' }}</div>
    @else
        <svg viewBox="0 0 {{ $W }} {{ $H }}" role="img" aria-label="{{ $title }}">
            <title>{{ $title }}</title>
            @for ($t = 0; $t <= 4; $t++)
                @php $v = $nice / 4 * $t; @endphp
                <line class="grid" x1="{{ $pl }}" x2="{{ $W - $pr }}" y1="{{ $y($v) }}" y2="{{ $y($v) }}"/>
                <text x="{{ $pl - 8 }}" y="{{ $y($v) + 4 }}" text-anchor="end">{{ $fmt($v) }}</text>
            @endfor
            @foreach ($labels as $i => $l)
                @if ($i % $every === 0 || $i === $count - 1 && ($count - 1) % $every === 0)
                    <text x="{{ $x($i) }}" y="{{ $H - 10 }}" text-anchor="middle">{{ $l }}</text>
                @endif
            @endforeach
            @foreach ($series as $s)
                @php
                    $pts = collect($s['values'])->map(fn ($v, $i) => round($x($i), 1) . ',' . round($y($v), 1))->implode(' ');
                    $area = count($series) === 1 && $count > 1
                        ? 'M' . round($x(0), 1) . ',' . round($y(0), 1) . ' L' . str_replace(' ', ' L', $pts) . ' L' . round($x($count - 1), 1) . ',' . round($y(0), 1) . ' Z'
                        : null;
                @endphp
                @if ($area) <path d="{{ $area }}" fill="{{ $s['color'] }}" opacity=".12"/> @endif
                <polyline points="{{ $pts }}" fill="none" stroke="{{ $s['color'] }}" stroke-width="2.5" stroke-linejoin="round" stroke-linecap="round" @if (!empty($s['dashed'])) stroke-dasharray="6 4" @endif/>
                @foreach ($s['values'] as $i => $v)
                    <circle cx="{{ $x($i) }}" cy="{{ $y($v) }}" r="{{ $count > 40 ? 0 : 3.5 }}" fill="#fff" stroke="{{ $s['color'] }}" stroke-width="2"><title>{{ $labels[$i] }} · {{ $s['label'] }}: {{ $fmt($v) }}</title></circle>
                @endforeach
            @endforeach
        </svg>
        <div class="legend">
            @foreach ($series as $s)
                <span><i class="sw" style="background: {{ $s['color'] }}"></i>{{ $s['label'] }}</span>
            @endforeach
        </div>
    @endif
</div>
