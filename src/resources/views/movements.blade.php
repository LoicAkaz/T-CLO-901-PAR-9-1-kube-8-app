@extends('layout')
@section('title', 'Movements')

@section('content')
    <div class="page-head">
        <div>
            <h1>Stock movements</h1>
            <p class="sub">Full audit trail of every entry, exit and adjustment.</p>
        </div>
        <form method="GET" class="actions">
            <div class="choice" style="gap:6px">
                @foreach (['' => 'All', 'in' => 'Stock in', 'out' => 'Stock out', 'adjust' => 'Adjustments'] as $k => $v)
                    <label><input type="radio" name="type" value="{{ $k }}" onchange="this.form.submit()" @checked((string) $type === (string) $k)><span>{{ $v }}</span></label>
                @endforeach
            </div>
        </form>
    </div>

    <div class="card flush">
        @if ($movements->isEmpty())
            <div class="empty">No movements yet.</div>
        @else
            <div class="table-wrap"><table>
                <thead><tr><th>Date</th><th>Item</th><th>Type</th><th class="num">Qty</th><th class="num">Balance after</th><th>Reference</th></tr></thead>
                <tbody>
                @foreach ($movements as $m)
                    <tr>
                        <td class="hint">{{ $m->created_at->format('Y-m-d H:i') }}</td>
                        <td><a class="name" href="{{ route('equipment.show', $m->equipment_id) }}">{{ $m->equipment->name }}</a><div class="hint mono">{{ $m->equipment->sku }}</div></td>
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
@endsection
