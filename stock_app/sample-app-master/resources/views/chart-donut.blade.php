{{--
    Donut chart + legend.
    $items: [['label' =>, 'value' =>, 'color' =>]], $title, $center (small caption), $money (bool, format legend values with decimals)
--}}
@php
    $total = (float) collect($items)->sum('value');
    $r = 62; $circ = 2 * M_PI * $r; $acc = 0;
@endphp
<div class="chart">
    @if ($total <= 0)
        <div class="chart-empty">{{ $empty ?? 'No data yet.' }}</div>
    @else
        <div class="donut">
            <svg viewBox="0 0 160 160" role="img" aria-label="{{ $title }}">
                <title>{{ $title }}</title>
                <circle cx="80" cy="80" r="{{ $r }}" fill="none" stroke="#eceef1" stroke-width="26"/>
                @foreach ($items as $it)
                    @php $len = $it['value'] / $total * $circ; @endphp
                    <circle cx="80" cy="80" r="{{ $r }}" fill="none" stroke="{{ $it['color'] }}" stroke-width="26"
                            stroke-dasharray="{{ round(max(0, $len - (count($items) > 1 ? 1.5 : 0)), 2) }} {{ round($circ - $len + (count($items) > 1 ? 1.5 : 0), 2) }}"
                            stroke-dashoffset="{{ round(-$acc, 2) }}" transform="rotate(-90 80 80)">
                        <title>{{ $it['label'] }}: {{ number_format($it['value'], 0) }} ({{ round($it['value'] / $total * 100) }}%)</title>
                    </circle>
                    @php $acc += $len; @endphp
                @endforeach
                <text x="80" y="78" text-anchor="middle" class="big">{{ number_format($total, 0) }}</text>
                <text x="80" y="95" text-anchor="middle">{{ $center ?? 'total' }}</text>
            </svg>
            <ul class="legend-list">
                @foreach ($items as $it)
                    <li><i class="sw" style="background: {{ $it['color'] }}"></i><span class="lbl">{{ $it['label'] }}</span>
                        <span class="pct">{{ $it['value'] > 0 && $it['value'] / $total < 0.005 ? '<1' : round($it['value'] / $total * 100) }}%</span></li>
                @endforeach
            </ul>
        </div>
    @endif
</div>
