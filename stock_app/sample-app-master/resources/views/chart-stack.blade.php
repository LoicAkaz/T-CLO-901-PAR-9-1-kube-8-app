{{-- Single stacked bar with legend. $items: [['label' =>, 'value' =>, 'color' =>]], $title --}}
@php $total = (float) collect($items)->sum('value'); @endphp
<div class="chart">
    @if ($total <= 0)
        <div class="chart-empty">{{ $empty ?? 'No data yet.' }}</div>
    @else
        <div class="stackbar" role="img" aria-label="{{ $title }}">
            @foreach ($items as $it)
                <span style="width: {{ $it['value'] / $total * 100 }}%; background: {{ $it['color'] }}" title="{{ $it['label'] }}: {{ $it['value'] }}"></span>
            @endforeach
        </div>
        <ul class="legend-list" style="margin-top:16px">
            @foreach ($items as $it)
                <li><i class="sw" style="background: {{ $it['color'] }}"></i><span class="lbl">{{ $it['label'] }}</span><span class="pct">{{ $it['value'] }}</span></li>
            @endforeach
        </ul>
    @endif
</div>
