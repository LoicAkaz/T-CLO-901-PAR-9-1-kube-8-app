{{-- Horizontal ranking bars. $items: [['label' =>, 'value' =>, 'note' =>]], $unit (e.g. "rentals") --}}
@php $max = max(1, (float) collect($items)->max('value')); @endphp
<div class="chart">
    @if (empty($items))
        <div class="chart-empty">{{ $empty ?? 'No data yet.' }}</div>
    @else
        <ol class="hbars">
            @foreach ($items as $it)
                <li>
                    <div class="row"><span class="lbl">{{ $it['label'] }}</span><span class="v">{{ $it['value'] }} {{ $unit ?? '' }}@if (!empty($it['note'])) <span class="hint">· {{ $it['note'] }}</span>@endif</span></div>
                    <div class="bar-track"><div class="bar-fill" style="width: {{ round($it['value'] / $max * 100) }}%"></div></div>
                </li>
            @endforeach
        </ol>
    @endif
</div>
