@extends('site-layout')
@section('title', 'My rentals')

@section('content')
<section class="page">
    <div class="wrap">
        <div class="page-head">
            <div>
                <h1>My rentals</h1>
                <p class="sub">Hello {{ strtok(auth()->user()->name, ' ') }}. Follow your requests and bookings here.</p>
            </div>
            <a class="btn primary" href="{{ route('catalog.index') }}">@include('icon', ['name' => 'plus']) New rental</a>
        </div>

        <div class="card flush">
            @if ($rentals->isEmpty())
                <div class="empty">You have no rentals yet. <a href="{{ route('catalog.index') }}">Browse the catalogue</a> to make your first request.</div>
            @else
                <div class="table-wrap"><table>
                    <thead><tr><th>#</th><th>Equipment</th><th>Period</th><th class="num">Total</th><th>Status</th><th></th></tr></thead>
                    <tbody>
                    @foreach ($rentals as $r)
                        <tr>
                            <td class="mono">{{ $r->id }}</td>
                            <td>{{ $r->quantity }} × <a class="name" href="{{ route('catalog.show', $r->equipment_id) }}">{{ $r->equipment->name }}</a>
                                @if ($r->staff_note)<div class="hint">Message from us: {{ $r->staff_note }}</div>@endif</td>
                            <td>{{ $r->start_date->format('d M') }} → {{ $r->end_date->format('d M Y') }}<div class="hint">{{ $r->days }} {{ \Illuminate\Support\Str::plural('day', $r->days) }}</div></td>
                            <td class="num"><strong>{{ number_format($r->total_price, 2) }}</strong></td>
                            <td>@include('rental-badge', ['rental' => $r])</td>
                            <td class="num">
                                @if (in_array($r->status, ['pending', 'approved']))
                                    <form method="POST" action="{{ route('rentals.cancel', $r) }}" onsubmit="return confirm('Cancel rental #{{ $r->id }}?')">
                                        @csrf <button class="btn sm danger" type="submit">Cancel</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table></div>
            @endif
        </div>
        @include('page-links', ['paginator' => $rentals])
    </div>
</section>
@endsection
