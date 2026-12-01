@extends('site-layout')
@section('title', 'Rental catalogue')
@section('description', 'Browse construction equipment available to rent: power tools, scaffolding, lifting gear and machinery.')

@section('content')
<section class="page-hero">
    <div class="wrap">
        <div class="eyebrow">Rental catalogue</div>
        <h1>Find your equipment</h1>
        <p>Choose an item, pick your dates and send a request. Prices are per day.</p>
    </div>
    <div class="hazard"></div>
</section>

<section class="page">
    <div class="wrap">
        <form method="GET" class="card filters" style="margin-bottom:26px">
            <div style="flex-grow:2">
                <label for="q">Search</label>
                <input id="q" type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Drill, scaffold, mixer…">
            </div>
            <div>
                <label for="category">Category</label>
                <select id="category" name="category">
                    <option value="">All categories</option>
                    @foreach ($categories as $c)
                        <option value="{{ $c }}" @selected(($filters['category'] ?? '') === $c)>{{ $c }}</option>
                    @endforeach
                </select>
            </div>
            <div class="shrink actions" style="padding-bottom:1px">
                <button class="btn dark" type="submit">Search</button>
                <a class="btn" href="{{ route('catalog.index') }}">Reset</a>
            </div>
        </form>

        @if ($items->isEmpty())
            <div class="card empty">No equipment matches your search.</div>
        @else
            <div class="grid cols-4">
                @foreach ($items as $e)
                    @include('item-card', ['e' => $e])
                @endforeach
            </div>
            @include('page-links', ['paginator' => $items])
        @endif
    </div>
</section>
@endsection
