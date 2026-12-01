@extends('site-layout')
@section('title', $item->name)
@section('description', \Illuminate\Support\Str::limit($item->description ?: 'Rent ' . $item->name . ' by the day.', 150))

@section('content')
<section class="page">
    <div class="wrap">
        <a class="crumb" href="{{ route('catalog.index') }}">@include('icon', ['name' => 'arrow-left']) Back to the catalogue</a>

        <div class="split" style="margin-top:6px">
            <div class="stack">
                <div class="item-art art-lg">@include('icon', ['name' => $item->icon])</div>
                <div class="card">
                    <div class="item-cat">{{ $item->category }}</div>
                    <h1 style="margin:4px 0 12px">{{ $item->name }}</h1>
                    <p class="muted" style="font-size:16px">{{ $item->description ?: 'Professional-grade equipment, inspected and ready for your site.' }}</p>
                    <dl class="detail" style="margin-top:20px">
                        <div><dt>Daily rate</dt><dd>{{ number_format($item->daily_rate, 2) }}</dd></div>
                        <div><dt>Available today</dt><dd>{{ $availableToday }} {{ $item->unit }}</dd></div>
                        <div><dt>Pick-up</dt><dd>{{ config('app.company.address') }}</dd></div>
                        <div><dt>Reference</dt><dd class="mono">{{ $item->sku }}</dd></div>
                    </dl>
                </div>
            </div>

            <div class="card rent-box" id="rent">
                <h2>Request this equipment</h2>
                <p class="muted">Free to request. We confirm availability before anything is charged.</p>

                @guest
                    <div class="stack">
                        <a class="btn primary block lg" href="{{ route('login', ['next' => route('catalog.show', $item, false)]) }}">Log in to rent</a>
                        <a class="btn block" href="{{ route('register', ['next' => route('catalog.show', $item, false)]) }}">Create a free account</a>
                    </div>
                @else
                    <form method="POST" action="{{ route('rentals.store') }}" id="rent-form" novalidate>
                        @csrf
                        <input type="hidden" name="equipment_id" value="{{ $item->id }}">
                        <div class="form-grid" style="gap:16px">
                            <div>
                                <label for="start_date">From</label>
                                <input id="start_date" type="date" name="start_date" min="{{ today()->toDateString() }}" value="{{ old('start_date', today()->addDay()->toDateString()) }}" required>
                                @error('start_date') <div class="err">{{ $message }}</div> @enderror
                            </div>
                            <div>
                                <label for="end_date">To (included)</label>
                                <input id="end_date" type="date" name="end_date" min="{{ today()->toDateString() }}" value="{{ old('end_date', today()->addDay()->toDateString()) }}" required>
                                @error('end_date') <div class="err">{{ $message }}</div> @enderror
                            </div>
                            <div class="full">
                                <label for="quantity">Quantity</label>
                                <input id="quantity" type="number" inputmode="numeric" min="1" name="quantity" value="{{ old('quantity', 1) }}" required>
                                @error('quantity') <div class="err">{{ $message }}</div> @enderror
                                @error('equipment_id') <div class="err">{{ $message }}</div> @enderror
                            </div>
                            <div class="full">
                                <label for="notes">Message (optional)</label>
                                <textarea id="notes" name="notes" rows="2" maxlength="2000" placeholder="Site, delivery needs, questions…">{{ old('notes') }}</textarea>
                            </div>
                        </div>

                        <div class="total-row">
                            <span class="muted" id="calc">1 day × {{ number_format($item->daily_rate, 2) }}</span>
                            <strong id="total">{{ number_format($item->daily_rate, 2) }}</strong>
                        </div>
                        <button class="btn primary block lg" type="submit">Send rental request</button>
                    </form>
                    <script>
                        (function () {
                            var rate = {{ (float) $item->daily_rate }}, maxDays = {{ $maxDays }};
                            var s = document.getElementById('start_date'), e = document.getElementById('end_date'), q = document.getElementById('quantity');
                            var calc = document.getElementById('calc'), total = document.getElementById('total');
                            function fmt(n) { return n.toFixed(2).replace(/\B(?=(\d{3})+(?!\d))/g, ','); }
                            function update() {
                                e.min = s.value || e.min;
                                if (s.value && e.value && e.value < s.value) { e.value = s.value; }
                                var d = (s.value && e.value) ? Math.round((new Date(e.value) - new Date(s.value)) / 86400000) + 1 : 0;
                                var n = parseInt(q.value, 10) || 0;
                                if (d < 1 || n < 1) { calc.textContent = 'Choose dates and quantity'; total.textContent = '—'; return; }
                                calc.textContent = n + ' × ' + d + (d === 1 ? ' day' : ' days') + ' × ' + fmt(rate) + (d > maxDays ? ' (max ' + maxDays + ' days)' : '');
                                total.textContent = fmt(rate * n * d);
                            }
                            [s, e, q].forEach(function (el) { el.addEventListener('input', update); }); update();
                        })();
                    </script>
                @endguest
            </div>
        </div>
    </div>
</section>
@endsection
