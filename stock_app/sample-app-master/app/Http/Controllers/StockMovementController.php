<?php

namespace App\Http\Controllers;

use App\Models\Equipment;
use App\Models\StockMovement;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class StockMovementController extends Controller
{
    public function index(Request $request)
    {
        $movements = StockMovement::with('equipment')
            ->when($request->filled('type'), fn ($q) => $q->where('type', $request->type))
            ->latest()
            ->simplePaginate(25)
            ->withQueryString();

        return view('movements', ['movements' => $movements, 'type' => $request->type]);
    }

    public function store(Request $request, Equipment $equipment)
    {
        $data = $request->validate([
            'type' => ['required', Rule::in(array_keys(StockMovement::TYPES))],
            'quantity' => ['required', 'integer', 'min:0', 'max:1000000'],
            'reference' => ['nullable', 'string', 'max:255'],
            'note' => ['nullable', 'string', 'max:2000'],
        ]);

        if ($data['type'] !== 'adjust' && $data['quantity'] < 1) {
            throw ValidationException::withMessages(['quantity' => 'Quantity must be at least 1.']);
        }

        $equipment->recordMovement($data['type'], $data['quantity'], $data['reference'] ?? null, $data['note'] ?? null);

        return redirect()->route('equipment.show', $equipment)->with('success', 'Stock movement recorded.');
    }

    /** JSON: GET /stock/api/movements */
    public function list()
    {
        return response()->json(StockMovement::with('equipment:id,name,sku')->latest()->limit(100)->get(), 200);
    }
}
