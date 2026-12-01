@extends('layout')
@section('title', 'Rentals')

@section('content')
    <div class="page-head">
        <div>
            <h1>Rentals</h1>
            <p class="sub">Review requests, hand equipment out and take it back. Stock updates automatically.</p>
        </div>
        <form method="GET" class="actions">
            <div class="choice" style="gap:6px">
                @foreach (['' => 'All'] + \App\Models\Rental::STATUSES as $k => $v)
                    <label><input type="radio" name="status" value="{{ $k }}" onchange="this.form.submit()" @checked((string) $status === (string) $k && ! $overdue)><span>{{ $v }}</span></label>
                @endforeach
            </div>
        </form>
    </div>

    @if ($overdue)
        <div class="flash bad">@include('icon', ['name' => 'alert']) <span>Showing overdue returns only. <a href="{{ route('stock.rentals.index') }}">Show all</a></span></div>
    @endif

    <div class="card flush">
        @if ($rentals->isEmpty())
            <div class="empty">No rentals {{ $status ? 'with this status' : 'yet' }}.</div>
        @else
            <div class="table-wrap"><table>
                <thead><tr><th>#</th><th>Customer</th><th>Equipment</th><th>Period</th><th class="num">Total</th><th>Status</th><th></th></tr></thead>
                <tbody>
                @foreach ($rentals as $r)
                    <tr>
                        <td class="mono">{{ $r->id }}</td>
                        <td>
                            <span class="name">{{ $r->user->name }}</span>
                            <div class="hint">{{ $r->user->company ?: $r->user->email }}@if ($r->user->phone) · {{ $r->user->phone }}@endif</div>
                        </td>
                        <td>
                            {{ $r->quantity }} × <a class="name" href="{{ route('equipment.show', $r->equipment_id) }}">{{ $r->equipment->name }}</a>
                            @if ($r->notes)<div class="hint">“{{ \Illuminate\Support\Str::limit($r->notes, 80) }}”</div>@endif
                            @if ($r->staff_note)<div class="hint">Staff: {{ $r->staff_note }}</div>@endif
                        </td>
                        <td>{{ $r->start_date->format('d M') }} → {{ $r->end_date->format('d M Y') }}<div class="hint">{{ $r->days }} {{ \Illuminate\Support\Str::plural('day', $r->days) }}</div></td>
                        <td class="num"><strong>{{ number_format($r->total_price, 2) }}</strong></td>
                        <td>@include('rental-badge', ['rental' => $r])</td>
                        <td class="num">
                            <div class="actions" style="justify-content:flex-end">
                                @if ($r->status === 'pending')
                                    <form method="POST" action="{{ route('stock.rentals.approve', $r) }}">@csrf<button class="btn sm good" type="submit">Approve</button></form>
                                @endif
                                @if ($r->status === 'approved')
                                    <form method="POST" action="{{ route('stock.rentals.pickup', $r) }}" onsubmit="return confirm('Hand over {{ $r->quantity }} × {{ addslashes($r->equipment->name) }}? Stock will be reduced.')">@csrf<button class="btn sm dark" type="submit">Hand over</button></form>
                                @endif
                                @if ($r->status === 'active')
                                    <form method="POST" action="{{ route('stock.rentals.return', $r) }}" onsubmit="return confirm('Confirm return? Stock will be increased.')">@csrf<button class="btn sm good" type="submit">Mark returned</button></form>
                                @endif
                                @if (in_array($r->status, ['pending', 'approved']))
                                    <form method="POST" action="{{ route('stock.rentals.reject', $r) }}" onsubmit="var n = prompt('Reason for rejecting (optional, shown to the customer):'); if (n === null) return false; this.staff_note.value = n; return true;">
                                        @csrf <input type="hidden" name="staff_note"><button class="btn sm danger" type="submit">Reject</button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table></div>
            @if ($rentals->hasPages())
                <div class="pager">
                    <span>@if ($rentals->previousPageUrl()) <a class="btn sm" href="{{ $rentals->previousPageUrl() }}">← Previous</a> @endif</span>
                    <span>@if ($rentals->nextPageUrl()) <a class="btn sm" href="{{ $rentals->nextPageUrl() }}">Next →</a> @endif</span>
                </div>
            @endif
        @endif
    </div>
@endsection
