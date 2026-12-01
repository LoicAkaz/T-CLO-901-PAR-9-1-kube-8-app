@extends('layout')
@php $editing = $item->exists; @endphp
@section('title', $editing ? 'Edit equipment' : 'New equipment')

@section('content')
    <div class="page-head">
        <div>
            <a class="crumb" href="{{ $editing ? route('equipment.show', $item) : route('equipment.index') }}">@include('icon', ['name' => 'arrow-left']) {{ $editing ? $item->name : 'All equipment' }}</a>
            <h1>{{ $editing ? 'Edit equipment' : 'New equipment' }}</h1>
            <p class="sub">{{ $editing ? 'Stock quantity changes through stock movements, so the history stays accurate.' : 'Create a new reference in your inventory.' }}</p>
        </div>
    </div>

    <form method="POST" class="card stack" style="max-width:920px" novalidate
          action="{{ $editing ? route('equipment.update', $item) : route('equipment.store') }}">
        @csrf
        @if ($editing) @method('PUT') @endif

        @if ($errors->any())
            <div class="flash bad" role="alert" style="margin:0">@include('icon', ['name' => 'alert']) <span>Please fix the {{ $errors->count() }} highlighted {{ \Illuminate\Support\Str::plural('field', $errors->count()) }} below.</span></div>
        @endif

        <div class="form-section">Identification</div>
        <div class="form-grid">
            <div class="full">
                <label for="name">Name</label>
                <input id="name" type="text" name="name" value="{{ old('name', $item->name) }}" required maxlength="255" placeholder="e.g. Hilti TE 30 rotary hammer">
                @error('name') <div class="err">{{ $message }}</div> @enderror
            </div>
            <div>
                <label for="sku">SKU / reference</label>
                <input id="sku" type="text" name="sku" value="{{ old('sku', $item->sku) }}" required maxlength="40" placeholder="e.g. PT-0042">
                @error('sku') <div class="err">{{ $message }}</div> @enderror
            </div>
            <div>
                <label for="location">Storage location</label>
                <input id="location" type="text" name="location" value="{{ old('location', $item->location) }}" maxlength="255" placeholder="e.g. Depot A – rack B2">
                @error('location') <div class="err">{{ $message }}</div> @enderror
            </div>
            <div class="full">
                <span class="label">Category</span>
                @include('choice', ['name' => 'category', 'options' => array_combine(\App\Models\Equipment::CATEGORIES, \App\Models\Equipment::CATEGORIES), 'value' => $item->category])
                @error('category') <div class="err">{{ $message }}</div> @enderror
            </div>
        </div>

        <div class="form-section">Stock</div>
        <div class="form-grid">
            @unless ($editing)
                <div>
                    <label for="quantity">Opening quantity</label>
                    <input id="quantity" type="number" inputmode="numeric" min="0" name="quantity" value="{{ old('quantity', 0) }}" required>
                    @error('quantity') <div class="err">{{ $message }}</div> @enderror
                </div>
            @endunless
            <div>
                <label for="min_quantity">Minimum stock level</label>
                <input id="min_quantity" type="number" inputmode="numeric" min="0" name="min_quantity" value="{{ old('min_quantity', $item->min_quantity ?? 0) }}" required>
                <div class="hint">You get a low-stock alert at or below this level.</div>
                @error('min_quantity') <div class="err">{{ $message }}</div> @enderror
            </div>
            <div>
                <label for="unit_cost">Purchase cost per unit</label>
                <input id="unit_cost" type="number" inputmode="decimal" step="0.01" min="0" name="unit_cost" value="{{ old('unit_cost', $item->unit_cost ?? 0) }}" required>
                @error('unit_cost') <div class="err">{{ $message }}</div> @enderror
            </div>
            <div>
                <label for="supplier">Supplier</label>
                <input id="supplier" type="text" name="supplier" value="{{ old('supplier', $item->supplier) }}" maxlength="255">
                @error('supplier') <div class="err">{{ $message }}</div> @enderror
            </div>
            <div class="full">
                <span class="label">Unit of measure</span>
                @include('choice', ['name' => 'unit', 'options' => array_combine(\App\Models\Equipment::UNITS, \App\Models\Equipment::UNITS), 'value' => $item->unit])
                @error('unit') <div class="err">{{ $message }}</div> @enderror
            </div>
            <div class="full">
                <span class="label">Status</span>
                @include('choice', ['name' => 'status', 'options' => \App\Models\Equipment::STATUSES, 'value' => $item->status])
                @error('status') <div class="err">{{ $message }}</div> @enderror
            </div>
        </div>

        <div class="form-section">Rental</div>
        <div class="form-grid">
            <div class="full">
                <span class="label">Available for rent on the website?</span>
                @include('choice', ['name' => 'rentable', 'options' => ['1' => 'Yes, customers can rent it', '0' => 'No, sale or internal use only'], 'value' => $item->rentable ? '1' : '0'])
                @error('rentable') <div class="err">{{ $message }}</div> @enderror
            </div>
            <div id="rate-field">
                <label for="daily_rate">Daily rental rate</label>
                <div class="field-suffix">
                    <input id="daily_rate" type="number" inputmode="decimal" step="0.01" min="0" name="daily_rate" value="{{ old('daily_rate', $item->daily_rate > 0 ? $item->daily_rate : '') }}" placeholder="0.00">
                    <span class="suffix">/ day</span>
                </div>
                @error('daily_rate') <div class="err">{{ $message }}</div> @enderror
            </div>
        </div>

        <div class="form-grid">
            <div class="full">
                <label for="description">Description</label>
                <textarea id="description" name="description" rows="3" maxlength="2000" placeholder="Specs, condition, accessories included…">{{ old('description', $item->description) }}</textarea>
                @error('description') <div class="err">{{ $message }}</div> @enderror
            </div>
        </div>

        <div class="actions">
            <button class="btn primary lg" type="submit">{{ $editing ? 'Save changes' : 'Create equipment' }}</button>
            <a class="btn lg" href="{{ $editing ? route('equipment.show', $item) : route('equipment.index') }}">Cancel</a>
        </div>
    </form>

    <script>
        (function () {
            var radios = document.querySelectorAll('input[name=rentable]'), field = document.getElementById('rate-field');
            function sync() {
                var on = document.querySelector('input[name=rentable]:checked');
                field.style.display = on && on.value === '1' ? '' : 'none';
            }
            radios.forEach(function (r) { r.addEventListener('change', sync); }); sync();
        })();
    </script>
@endsection
