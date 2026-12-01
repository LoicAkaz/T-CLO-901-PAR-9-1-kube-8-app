<a class="item-card" href="{{ route('catalog.show', $e) }}">
    <div class="item-art">@include('icon', ['name' => $e->icon])</div>
    <div class="item-body">
        <div class="item-cat">{{ $e->category }}</div>
        <h3>{{ $e->name }}</h3>
        @if ($e->description)<p class="hint" style="margin:0">{{ \Illuminate\Support\Str::limit($e->description, 70) }}</p>@endif
        <div class="item-foot">
            <div class="price">{{ number_format($e->daily_rate, 2) }} <small>/ day</small></div>
            @if ($e->quantity > 0)
                <span class="badge b-ok">Available</span>
            @else
                <span class="badge b-out">Out of stock</span>
            @endif
        </div>
    </div>
</a>
