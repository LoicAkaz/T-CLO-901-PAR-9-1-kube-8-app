{{--
    Vertical bar chart (inline SVG).
    $labels, $values, $tips (hover text per bar), $title, optional $color, $prefix.
--}}
@php
    $W = 560; $H = 240; $pl = 54; $pr = 12; $pt = 22; $pb = 30;
    $color = $color ?? '#ffc400';
    $max = max(4, (float) max($values ?: [0]));
    $mag = 10 ** floor(log10($max)); $n = $max / $mag;
    $nice = ($n <= 1 ? 1 : ($n <= 2 ? 2 : ($n <= 5 ? 5 : 10))) * $mag;
    $count = max(1, count($values));
    $slot = ($W - $pl - $pr) / $count; $bw = min(64, $slot * .6);
    $y = fn ($v) => $pt + ($H - $pt - $pb) * (1 - $v / $nice);
    $fmt = fn ($v) => number_format($v, 0);
@endphp
<div class="chart">
    @if (array_sum($values) <= 0)
        <div class="chart-empty">{{ $empty ?? 'No data yet.' }}</div>
    @else
        <svg viewBox="0 0 {{ $W }} {{ $H }}" role="img" aria-label="{{ $title }}">
            <title>{{ $title }}</title>
            @for ($t = 0; $t <= 4; $t++)
                @php $v = $nice / 4 * $t; @endphp
                <line class="grid" x1="{{ $pl }}" x2="{{ $W - $pr }}" y1="{{ $y($v) }}" y2="{{ $y($v) }}"/>
                <text x="{{ $pl - 8 }}" y="{{ $y($v) + 4 }}" text-anchor="end">{{ $fmt($v) }}</text>
            @endfor
            @foreach ($values as $i => $v)
                @php $cx = $pl + $slot * $i + $slot / 2; $top = $y($v); @endphp
                <rect x="{{ $cx - $bw / 2 }}" y="{{ $top }}" width="{{ $bw }}" height="{{ max(0, $y(0) - $top) }}" rx="4" fill="{{ $color }}">
                    <title>{{ $tips[$i] ?? $fmt($v) }}</title>
                </rect>
                @if ($v > 0) <text x="{{ $cx }}" y="{{ $top - 6 }}" text-anchor="middle" class="val">{{ $fmt($v) }}</text> @endif
                <text x="{{ $cx }}" y="{{ $H - 10 }}" text-anchor="middle">{{ $labels[$i] }}</text>
            @endforeach
        </svg>
    @endif
</div>
