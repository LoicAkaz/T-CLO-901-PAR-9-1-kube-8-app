@extends('layout')
@section('title', $item->name)

@section('content')
    <div class="page-head">
        <div>
            <a class="crumb" href="{{ route('equipment.index') }}">@include('icon', ['name' => 'arrow-left']) All equipment</a>
            <h1>{{ $item->name }}</h1>
            <p class="sub"><span class="mono">{{ $item->sku }}</span> · {{ $item->category }} &nbsp;@include('stock-badge', ['item' => $item])
                @if ($item->rentable) <span class="badge b-info">For rent · {{ number_format($item->daily_rate, 2) }}/day</span> @endif</p>
        </div>
        <div class="actions">
            <a class="btn" href="{{ route('equipment.edit', $item) }}">@include('icon', ['name' => 'edit']) Edit</a>
            <form method="POST" action="{{ route('equipment.destroy', $item) }}"
                  onsubmit="return confirm('Delete {{ addslashes($item->name) }} and its whole movement history?')">
                @csrf @method('DELETE')
                <button class="btn danger" type="submit">Delete</button>
            </form>
        </div>
    </div>

    <div class="grid cols-4" style="margin-bottom:20px">
        <div class="kpi {{ $item->is_low_stock ? 'alert' : '' }}"><div class="ico">@include('icon', ['name' => 'box'])</div><div><div class="n">{{ $item->quantity }} <small style="font-size:14px;font-weight:700;color:var(--muted)">{{ $item->unit }}</small></div><div class="l">In stock · min {{ $item->min_quantity }}</div></div></div>
        <div class="kpi"><div class="ico">@include('icon', ['name' => 'trending'])</div><div><div class="n">{{ number_format($item->unit_cost, 2) }}</div><div class="l">Purchase cost / unit</div></div></div>
        <div class="kpi"><div class="ico">@include('icon', ['name' => 'layers'])</div><div><div class="n">{{ number_format($item->stock_value, 2) }}</div><div class="l">Stock value</div></div></div>
        <div class="kpi info"><div class="ico">@include('icon', ['name' => 'key'])</div><div><div class="n">{{ $onRent }}</div><div class="l">Currently on rent</div></div></div>
    </div>

    <div class="split">
        <div class="stack">
            <div class="card" id="movement">
                <h2>Record a stock movement</h2>
                <form method="POST" action="{{ route('movements.store', $item) }}" novalidate>
                    @csrf
                    <div class="form-grid">
                        <div class="full">
                            <span class="label">Type</span>
                            @include('choice', ['name' => 'type', 'options' => \App\Models\StockMovement::TYPES, 'value' => 'out'])
                            @error('type') <div class="err">{{ $message }}</div> @enderror
                        </div>
                        <div>
                            <label for="quantity">Quantity</label>
                            <input id="quantity" type="number" inputmode="numeric" min="0" name="quantity" value="{{ old('quantity') }}" required>
                            <div class="hint" id="qty-hint"></div>
                            @error('quantity') <div class="err">{{ $message }}</div> @enderror
                        </div>
                        <div>
                            <label for="reference" id="ref-label">Site / reference</label>
                            <input id="reference" type="text" name="reference" value="{{ old('reference') }}" maxlength="255" placeholder="Site name, supplier, PO number…">
                            @error('reference') <div class="err">{{ $message }}</div> @enderror
                        </div>
                        <div class="full">
                            <label for="note">Note</label>
                            <textarea id="note" name="note" rows="2" maxlength="2000">{{ old('note') }}</textarea>
                            @error('note') <div class="err">{{ $message }}</div> @enderror
                        </div>
                    </div>
                    <div class="actions" style="margin-top:18px"><button class="btn primary" type="submit">Record movement</button></div>
                </form>
            </div>

            <div class="card">
                <h2>Details</h2>
                <dl class="detail">
                    <div><dt>Location</dt><dd>{{ $item->location ?: '—' }}</dd></div>
                    <div><dt>Supplier</dt><dd>{{ $item->supplier ?: '—' }}</dd></div>
                    <div><dt>Status</dt><dd>{{ \App\Models\Equipment::STATUSES[$item->status] ?? $item->status }}</dd></div>
                    <div><dt>Added</dt><dd>{{ $item->created_at->format('Y-m-d') }}</dd></div>
                    @if ($item->description)<div style="grid-column:1/-1"><dt>Description</dt><dd style="font-weight:400">{{ $item->description }}</dd></div>@endif
                </dl>
            </div>
        </div>

        <div class="stack">
        @if ($history->count() >= 2)
            <div class="card chart-card">
                <h2>Stock level <small>after each of the last {{ $history->count() }} movements</small></h2>
                @include('chart-line', [
                    'title' => 'Stock level of ' . $item->name . ' after each recent movement',
                    'labels' => $history->map(fn ($m) => $m->created_at->format('d M'))->all(),
                    'series' => [['label' => 'In stock', 'color' => '#1e252d', 'values' => $history->pluck('balance_after')->all()]],
                ])
            </div>
        @endif
        <div class="card flush">
            <div class="card-head"><h2>Movement history</h2></div>
            @if ($movements->isEmpty())
                <div class="empty">No movements recorded.</div>
            @else
                <div class="table-wrap"><table>
                    <thead><tr><th>Date</th><th>Type</th><th class="num">Qty</th><th class="num">Balance</th><th>Reference</th></tr></thead>
                    <tbody>
                    @foreach ($movements as $m)
                        <tr>
                            <td class="hint">{{ $m->created_at->format('Y-m-d H:i') }}</td>
                            <td>@include('movement-badge', ['type' => $m->type])</td>
                            <td class="num">{{ $m->type === 'out' ? '−' : ($m->type === 'in' ? '+' : '=') }}{{ $m->quantity }}</td>
                            <td class="num">{{ $m->balance_after }}</td>
                            <td>{{ $m->reference ?: '—' }}@if ($m->note)<div class="hint">{{ $m->note }}</div>@endif</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table></div>
                @if ($movements->previousPageUrl() || $movements->nextPageUrl())
                    <div class="pager">
                        <span>@if ($movements->previousPageUrl()) <a class="btn sm" href="{{ $movements->previousPageUrl() }}">← Newer</a> @endif</span>
                        <span>@if ($movements->nextPageUrl()) <a class="btn sm" href="{{ $movements->nextPageUrl() }}">Older →</a> @endif</span>
                    </div>
                @endif
            @endif
        </div>
        </div>
    </div>

    <script>
        (function () {
            var radios = document.querySelectorAll('input[name=type]'), qty = document.getElementById('quantity');
            var hint = document.getElementById('qty-hint'), ref = document.getElementById('ref-label');
            var stock = {{ (int) $item->quantity }};
            function update() {
                var t = document.querySelector('input[name=type]:checked').value;
                if (t === 'in') {
                    hint.textContent = 'Units received. New stock = ' + stock + ' + quantity.';
                    ref.textContent = 'Supplier / PO number'; qty.removeAttribute('max'); qty.min = 1;
                } else if (t === 'out') {
                    hint.textContent = 'Units leaving the depot (max ' + stock + ').';
                    ref.textContent = 'Destination site / project'; qty.max = stock; qty.min = 1;
                } else {
                    hint.textContent = 'Enter the counted quantity; it replaces the current stock of ' + stock + '.';
                    ref.textContent = 'Reason'; qty.removeAttribute('max'); qty.min = 0;
                }
            }
            radios.forEach(function (r) { r.addEventListener('change', update); }); update();
        })();
    </script>
@endsection
