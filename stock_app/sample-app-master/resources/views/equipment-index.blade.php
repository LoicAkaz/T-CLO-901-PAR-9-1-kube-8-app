@extends('layout')
@section('title', 'Equipment')

@section('content')
    <div class="page-head">
        <div>
            <h1>Equipment</h1>
            <p class="sub">Every reference in your inventory.</p>
        </div>
        <a class="btn primary" href="{{ route('equipment.create') }}">@include('icon', ['name' => 'plus']) Add equipment</a>
    </div>

    <form method="GET" class="card filters" style="margin-bottom:20px">
        <div style="flex-grow:2">
            <label for="q">Search</label>
            <input id="q" type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Name, SKU or location">
        </div>
        <div>
            <label for="category">Category</label>
            <select id="category" name="category">
                <option value="">All categories</option>
                @foreach (\App\Models\Equipment::CATEGORIES as $c)
                    <option value="{{ $c }}" @selected(($filters['category'] ?? '') === $c)>{{ $c }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="status">Status</label>
            <select id="status" name="status">
                <option value="">Any status</option>
                @foreach (\App\Models\Equipment::STATUSES as $k => $v)
                    <option value="{{ $k }}" @selected(($filters['status'] ?? '') === $k)>{{ $v }}</option>
                @endforeach
            </select>
        </div>
        <div class="shrink"><label class="check"><input type="checkbox" name="low" value="1" @checked(!empty($filters['low']))> Low stock</label></div>
        <div class="shrink"><label class="check"><input type="checkbox" name="rentable" value="1" @checked(!empty($filters['rentable']))> For rent</label></div>
        <div class="shrink actions" style="padding-bottom:1px">
            <button class="btn dark" type="submit">Filter</button>
            <a class="btn" href="{{ route('equipment.index') }}">Reset</a>
        </div>
    </form>

    <div class="card flush">
        @if ($items->isEmpty())
            <div class="empty">No equipment matches. <a href="{{ route('equipment.create') }}">Add one</a>.</div>
        @else
            <div class="table-wrap"><table>
                <thead><tr>
                    <th>Item</th><th>Category</th><th>Location</th>
                    <th class="num">Stock</th><th class="num">Min</th><th class="num">Rent / day</th><th>State</th><th></th>
                </tr></thead>
                <tbody>
                @foreach ($items as $e)
                    <tr>
                        <td><a class="name" href="{{ route('equipment.show', $e) }}">{{ $e->name }}</a><div class="hint mono">{{ $e->sku }}</div></td>
                        <td>{{ $e->category }}</td>
                        <td>{{ $e->location ?: '—' }}</td>
                        <td class="num"><strong>{{ $e->quantity }}</strong> <span class="hint">{{ $e->unit }}</span></td>
                        <td class="num">{{ $e->min_quantity }}</td>
                        <td class="num">{{ $e->rentable ? number_format($e->daily_rate, 2) : '—' }}</td>
                        <td>@include('stock-badge', ['item' => $e])</td>
                        <td class="num"><div class="actions" style="justify-content:flex-end">
                            <a class="btn sm" href="{{ route('equipment.show', $e) }}#movement">Move stock</a>
                            <a class="btn sm" href="{{ route('equipment.edit', $e) }}">Edit</a>
                        </div></td>
                    </tr>
                @endforeach
                </tbody>
            </table></div>
            @if ($items->previousPageUrl() || $items->nextPageUrl())
                <div class="pager">
                    <span>@if ($items->previousPageUrl()) <a class="btn sm" href="{{ $items->previousPageUrl() }}">← Previous</a> @endif</span>
                    <span>@if ($items->nextPageUrl()) <a class="btn sm" href="{{ $items->nextPageUrl() }}">Next →</a> @endif</span>
                </div>
            @endif
        @endif
    </div>
@endsection
