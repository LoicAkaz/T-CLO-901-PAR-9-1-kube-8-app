<?php

namespace App\Http\Controllers;

use App\Models\Equipment;
use App\Models\StockMovement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class EquipmentController extends Controller
{
    private function filtered(Request $request)
    {
        return Equipment::query()
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = '%' . $request->q . '%';
                $q->where(function ($q) use ($term) {
                    $q->where('name', 'like', $term)
                        ->orWhere('sku', 'like', $term)
                        ->orWhere('location', 'like', $term);
                });
            })
            ->when($request->filled('category'), fn ($q) => $q->where('category', $request->category))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->boolean('low'), fn ($q) => $q->lowStock())
            ->when($request->boolean('rentable'), fn ($q) => $q->where('rentable', true))
            ->orderBy('name');
    }

    public function index(Request $request)
    {
        return view('equipment-index', [
            'items' => $this->filtered($request)->simplePaginate(15)->withQueryString(),
            'filters' => $request->only(['q', 'category', 'status', 'low', 'rentable']),
        ]);
    }

    public function create()
    {
        return view('equipment-form', ['item' => new Equipment(['unit' => 'unit', 'status' => 'available', 'rentable' => false])]);
    }

    private function rules(?Equipment $equipment = null): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'sku' => ['required', 'string', 'max:40', Rule::unique('equipment', 'sku')->ignore($equipment)],
            'category' => ['required', Rule::in(Equipment::CATEGORIES)],
            'unit' => ['required', Rule::in(Equipment::UNITS)],
            'min_quantity' => ['required', 'integer', 'min:0', 'max:1000000'],
            'unit_cost' => ['required', 'numeric', 'min:0', 'max:9999999999'],
            'location' => ['nullable', 'string', 'max:255'],
            'supplier' => ['nullable', 'string', 'max:255'],
            'status' => ['required', Rule::in(array_keys(Equipment::STATUSES))],
            'rentable' => ['required', 'boolean'],
            'daily_rate' => request()->boolean('rentable')
                ? ['required', 'numeric', 'gt:0', 'max:99999999']
                : ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'description' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /** A non-rentable item has no rate; keep the column non-null. */
    private function normalize(array $data): array
    {
        $data['daily_rate'] = $data['rentable'] ? $data['daily_rate'] : 0;

        return $data;
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->rules() + [
            'quantity' => ['required', 'integer', 'min:0', 'max:1000000'],
        ]);
        $data = $this->normalize($data);

        $equipment = DB::transaction(function () use ($data) {
            $equipment = Equipment::create($data);

            if ($equipment->quantity > 0) {
                StockMovement::create([
                    'equipment_id' => $equipment->id,
                    'type' => 'in',
                    'quantity' => $equipment->quantity,
                    'balance_after' => $equipment->quantity,
                    'reference' => 'Opening stock',
                ]);
            }

            return $equipment;
        });

        return redirect()->route('equipment.show', $equipment)->with('success', 'Equipment created.');
    }

    public function show(Equipment $equipment)
    {
        return view('equipment-show', [
            'item' => $equipment,
            // balance after each of the last 30 movements, oldest first (for the stock-level chart)
            'history' => $equipment->movements()->reorder()->orderByDesc('id')->limit(30)->get()->reverse()->values(),
            'onRent' => (int) $equipment->rentals()->where('status', 'active')->sum('quantity'),
            'movements' =>$equipment->movements()->simplePaginate(10),
        ]);
    }

    public function edit(Equipment $equipment)
    {
        return view('equipment-form', ['item' => $equipment]);
    }

    public function update(Request $request, Equipment $equipment)
    {
        // Quantity is only changed through stock movements so history stays accurate.
        $equipment->update($this->normalize($request->validate($this->rules($equipment))));

        return redirect()->route('equipment.show', $equipment)->with('success', 'Equipment updated.');
    }

    public function destroy(Equipment $equipment)
    {
        if ($equipment->rentals()->exists()) {
            return back()->with('error', 'This item has rental history and cannot be deleted. Mark it as retired instead.');
        }

        $equipment->delete();

        return redirect()->route('equipment.index')->with('success', 'Equipment deleted.');
    }

    /** JSON: GET /api/equipment */
    public function list(Request $request)
    {
        return response()->json($this->filtered($request)->get()->append(['is_low_stock', 'stock_value']), 200);
    }
}
