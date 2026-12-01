<?php

namespace App\Http\Controllers;

use App\Models\Equipment;
use Illuminate\Http\Request;

class CatalogController extends Controller
{
    public function index(Request $request)
    {
        $items = Equipment::rentable()
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = '%' . $request->q . '%';
                $q->where(fn ($q) => $q->where('name', 'like', $term)->orWhere('description', 'like', $term));
            })
            ->when($request->filled('category'), fn ($q) => $q->where('category', $request->category))
            ->orderBy('category')->orderBy('name')
            ->paginate(12)->withQueryString();

        return view('catalog-index', [
            'items' => $items,
            'filters' => $request->only(['q', 'category']),
            'categories' => Equipment::rentable()->distinct()->orderBy('category')->pluck('category'),
        ]);
    }

    public function show(Equipment $equipment)
    {
        abort_unless($equipment->rentable && $equipment->status === 'available', 404);

        return view('catalog-show', [
            'item' => $equipment,
            'availableToday' => $equipment->availableBetween(today(), today()),
            'maxDays' => \App\Models\Rental::MAX_DAYS,
        ]);
    }
}
