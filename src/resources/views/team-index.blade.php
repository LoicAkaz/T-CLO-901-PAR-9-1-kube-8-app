@extends('layout')
@section('title', 'Team')

@section('content')
    <div class="page-head">
        <div>
            <h1>Team &amp; accounts</h1>
            <p class="sub">Staff can manage stock and rentals. Customers can only rent equipment.</p>
        </div>
        <a class="btn primary" href="{{ route('team.create') }}">@include('icon', ['name' => 'plus']) New staff account</a>
    </div>

    <div class="card filters" style="margin-bottom:20px">
        <div class="shrink">
            <span class="label">Show</span>
            <div class="choice" style="gap:6px">
                @foreach (['all' => 'All', 'staff' => 'Staff', 'customer' => 'Customers'] as $k => $v)
                    <label>
                        <input type="radio" name="_r" onclick="location = '{{ route('team.index', array_filter(['role' => $k === 'all' ? null : $k, 'q' => $q])) }}'" @checked(($role ?? 'all') === $k)>
                        <span>{{ $v }} <b class="count">{{ $counts[$k] }}</b></span>
                    </label>
                @endforeach
            </div>
        </div>
        <form method="GET" style="flex:1 1 260px;display:flex;gap:8px;align-items:flex-end">
            @if ($role) <input type="hidden" name="role" value="{{ $role }}"> @endif
            <div style="flex:1">
                <label for="q">Search</label>
                <input id="q" type="search" name="q" value="{{ $q }}" placeholder="Name, email or company">
            </div>
            <button class="btn dark" type="submit">Search</button>
        </form>
    </div>

    <div class="card flush">
        @if ($users->isEmpty())
            <div class="empty">No accounts match.</div>
        @else
            <div class="table-wrap"><table>
                <thead><tr><th>Name</th><th>Role</th><th>Contact</th><th class="num">Rentals</th><th>Joined</th><th></th></tr></thead>
                <tbody>
                @foreach ($users as $u)
                    <tr>
                        <td>
                            <div style="display:flex;gap:12px;align-items:center">
                                <div class="avatar" style="width:34px;height:34px;font-size:14px">{{ strtoupper(mb_substr($u->name, 0, 1)) }}</div>
                                <div><span class="name">{{ $u->name }}</span>@if ($u->id === auth()->id()) <span class="badge b-info">You</span>@endif
                                    <div class="hint">{{ $u->email }}</div></div>
                            </div>
                        </td>
                        <td>@if ($u->isStaff()) <span class="badge b-low">Staff</span> @else <span class="badge b-grey">Customer</span> @endif</td>
                        <td>{{ $u->company ?: '—' }}<div class="hint">{{ $u->phone ?: '' }}</div></td>
                        <td class="num">{{ $u->rentals_count }}</td>
                        <td class="hint">{{ $u->created_at?->format('Y-m-d') }}</td>
                        <td class="num"><a class="btn sm" href="{{ route('team.edit', $u) }}">Edit</a></td>
                    </tr>
                @endforeach
                </tbody>
            </table></div>
            @if ($users->hasPages())
                <div class="pager">
                    <span>@if ($users->previousPageUrl()) <a class="btn sm" href="{{ $users->previousPageUrl() }}">← Previous</a> @endif</span>
                    <span>@if ($users->nextPageUrl()) <a class="btn sm" href="{{ $users->nextPageUrl() }}">Next →</a> @endif</span>
                </div>
            @endif
        @endif
    </div>
@endsection
