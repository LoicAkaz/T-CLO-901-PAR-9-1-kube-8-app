@extends('layout')
@section('title', 'Dashboard')

@section('content')
    <div class="page-head">
        <div>
            <h1>Good {{ now()->hour < 12 ? 'morning' : (now()->hour < 18 ? 'afternoon' : 'evening') }}, {{ strtok(auth()->user()->name, ' ') }}</h1>
            <p class="sub">Here is what is happening in your depot today.</p>
        </div>
        <div class="actions">
            <a class="btn" href="{{ route('stock.rentals.index') }}">@include('icon', ['name' => 'key']) Rentals</a>
            <a class="btn primary" href="{{ route('equipment.create') }}">@include('icon', ['name' => 'plus']) Add equipment</a>
        </div>
    </div>

    <div class="grid cols-4" style="margin-bottom:20px">
        <a class="kpi" href="{{ route('equipment.index') }}"><div class="ico">@include('icon', ['name' => 'box'])</div><div><div class="n">{{ number_format($stats['references']) }}</div><div class="l">References</div></div></a>
        <div class="kpi"><div class="ico">@include('icon', ['name' => 'layers'])</div><div><div class="n">{{ number_format($stats['units']) }}</div><div class="l">Units in stock</div></div></div>
        <div class="kpi"><div class="ico">@include('icon', ['name' => 'trending'])</div><div><div class="n">{{ number_format($stats['stock_value'], 0) }}</div><div class="l">Stock value</div></div></div>
        <a class="kpi {{ $stats['low_stock'] ? 'alert' : 'good' }}" href="{{ route('equipment.index', ['low' => 1]) }}"><div class="ico">@include('icon', ['name' => 'alert'])</div><div><div class="n">{{ $stats['low_stock'] }}</div><div class="l">Low or empty stock</div></div></a>
        <a class="kpi {{ $stats['rentals_pending'] ? '' : 'good' }}" href="{{ route('stock.rentals.index', ['status' => 'pending']) }}"><div class="ico">@include('icon', ['name' => 'clock'])</div><div><div class="n">{{ $stats['rentals_pending'] }}</div><div class="l">Rental requests to review</div></div></a>
        <a class="kpi info" href="{{ route('stock.rentals.index', ['status' => 'active']) }}"><div class="ico">@include('icon', ['name' => 'key'])</div><div><div class="n">{{ $stats['rentals_active'] }}</div><div class="l">Items on rent</div></div></a>
        <a class="kpi {{ $stats['rentals_overdue'] ? 'alert' : 'good' }}" href="{{ route('stock.rentals.index', ['overdue' => 1]) }}"><div class="ico">@include('icon', ['name' => 'calendar'])</div><div><div class="n">{{ $stats['rentals_overdue'] }}</div><div class="l">Overdue returns</div></div></a>
        <div class="kpi"><div class="ico">@include('icon', ['name' => 'wrench'])</div><div><div class="n">{{ $stats['in_maintenance'] }}</div><div class="l">In maintenance</div></div></div>
    </div>

    <div class="grid cols-2" style="margin-bottom:20px">
        <div class="card chart-card">
            <h2>Stock movements <small>last 30 days, units, excl. opening stock</small></h2>
            @include('chart-line', [
                'title' => 'Units received and issued per day over the last 30 days',
                'labels' => collect($charts['days'])->pluck('label')->all(),
                'series' => [
                    ['label' => 'Stock in', 'color' => '#17803f', 'values' => collect($charts['days'])->pluck('in')->all()],
                    ['label' => 'Stock out', 'color' => '#c22b2b', 'values' => collect($charts['days'])->pluck('out')->all(), 'dashed' => true],
                ],
                'empty' => 'No stock movements in the last 30 days.',
            ])
        </div>
        <div class="card chart-card">
            <h2>Rental revenue <small>by start month, confirmed rentals</small></h2>
            @include('chart-bars', [
                'title' => 'Rental revenue per month over the last 6 months',
                'labels' => collect($charts['months'])->pluck('label')->values()->all(),
                'values' => collect($charts['months'])->pluck('revenue')->values()->all(),
                'tips' => collect($charts['months'])->map(fn ($m) => $m['label'] . ': ' . number_format($m['revenue'], 2) . ' · ' . $m['count'] . ' rental(s)')->values()->all(),
                'empty' => 'No confirmed rentals in the last 6 months.',
            ])
        </div>
    </div>

    <div class="grid cols-3" style="margin-bottom:20px">
        <div class="card chart-card">
            <h2>Stock value by category</h2>
            @include('chart-donut', ['title' => 'Share of stock value by category', 'items' => $charts['donut'], 'center' => 'stock value', 'empty' => 'Add equipment to see its value here.'])
        </div>
        <div class="card chart-card">
            <h2>Most rented equipment</h2>
            @include('chart-hbars', ['items' => $charts['topRented'], 'unit' => 'rentals', 'empty' => 'No rentals yet.'])
        </div>
        <div class="card chart-card">
            <h2>Rentals by status</h2>
            @include('chart-stack', ['title' => 'Number of rentals per status', 'items' => $charts['statuses'], 'empty' => 'No rentals yet.'])
        </div>
    </div>

    @if ($pendingRentals->isNotEmpty())
        <div class="card flush" style="margin-bottom:20px">
            <div class="card-head"><h2>Rental requests awaiting approval</h2><a class="btn sm" href="{{ route('stock.rentals.index', ['status' => 'pending']) }}">Review all</a></div>
            <div class="table-wrap"><table>
                <thead><tr><th>Customer</th><th>Equipment</th><th>Period</th><th class="num">Total</th></tr></thead>
                <tbody>
                @foreach ($pendingRentals as $r)
                    <tr>
                        <td><span class="name">{{ $r->user->name }}</span>@if ($r->user->company)<div class="hint">{{ $r->user->company }}</div>@endif</td>
                        <td>{{ $r->quantity }} × <a href="{{ route('equipment.show', $r->equipment_id) }}">{{ $r->equipment->name }}</a></td>
                        <td>{{ $r->start_date->format('d M') }} → {{ $r->end_date->format('d M Y') }} <span class="hint">({{ $r->days }}d)</span></td>
                        <td class="num"><strong>{{ number_format($r->total_price, 2) }}</strong></td>
                    </tr>
                @endforeach
                </tbody>
            </table></div>
        </div>
    @endif

    <div class="grid cols-2" style="margin-bottom:20px">
        <div class="card flush">
            <div class="card-head"><h2>Low stock alerts</h2><a class="btn sm" href="{{ route('equipment.index', ['low' => 1]) }}">See all</a></div>
            @if ($lowStock->isEmpty())
                <div class="empty">All items are above their minimum level.</div>
            @else
                <div class="table-wrap"><table>
                    <thead><tr><th>Item</th><th class="num">Stock</th><th class="num">Min</th><th></th></tr></thead>
                    <tbody>
                    @foreach ($lowStock as $e)
                        <tr>
                            <td><a class="name" href="{{ route('equipment.show', $e) }}">{{ $e->name }}</a><div class="hint mono">{{ $e->sku }}</div></td>
                            <td class="num"><span class="badge {{ $e->quantity === 0 ? 'b-out' : 'b-low' }}">{{ $e->quantity }} {{ $e->unit }}</span></td>
                            <td class="num">{{ $e->min_quantity }}</td>
                            <td class="num"><a class="btn sm" href="{{ route('equipment.show', $e) }}#movement">Restock</a></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table></div>
            @endif
        </div>

        <div class="card flush">
            <div class="card-head"><h2>Recent movements</h2><a class="btn sm" href="{{ route('movements.index') }}">History</a></div>
            @if ($recent->isEmpty())
                <div class="empty">No movements yet.</div>
            @else
                <div class="table-wrap"><table>
                    <thead><tr><th>Item</th><th>Type</th><th class="num">Qty</th><th>When</th></tr></thead>
                    <tbody>
                    @foreach ($recent as $m)
                        <tr>
                            <td><a class="name" href="{{ route('equipment.show', $m->equipment_id) }}">{{ $m->equipment->name }}</a></td>
                            <td>@include('movement-badge', ['type' => $m->type])</td>
                            <td class="num">{{ $m->type === 'out' ? '−' : ($m->type === 'in' ? '+' : '=') }}{{ $m->quantity }}</td>
                            <td class="hint">{{ $m->created_at->diffForHumans() }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table></div>
            @endif
        </div>
    </div>
@endsection
