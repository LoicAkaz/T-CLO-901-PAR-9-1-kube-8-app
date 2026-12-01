<?php

namespace App\Http\Controllers;

use App\Models\Equipment;
use App\Models\Rental;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Customer side of renting: request, list own rentals, cancel. */
class RentalController extends Controller
{
    public function mine(Request $request)
    {
        return view('my-rentals', [
            'rentals' => $request->user()->rentals()->with('equipment')->paginate(10),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'equipment_id' => ['required', 'integer', 'exists:equipment,id'],
            'quantity' => ['required', 'integer', 'min:1', 'max:10000'],
            'start_date' => ['required', 'date', 'after_or_equal:today'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $days = Rental::daysBetween($data['start_date'], $data['end_date']);
        if ($days > Rental::MAX_DAYS) {
            throw ValidationException::withMessages([
                'end_date' => 'A rental cannot exceed ' . Rental::MAX_DAYS . ' days. Contact us for longer hires.',
            ]);
        }

        $rental = DB::transaction(function () use ($request, $data, $days) {
            $equipment = Equipment::lockForUpdate()->findOrFail($data['equipment_id']);

            if (! $equipment->rentable || $equipment->status !== 'available') {
                throw ValidationException::withMessages(['equipment_id' => 'This equipment is not available for rent.']);
            }

            $available = $equipment->availableBetween($data['start_date'], $data['end_date']);
            if ($data['quantity'] > $available) {
                throw ValidationException::withMessages([
                    'quantity' => $available > 0
                        ? "Only {$available} available for these dates."
                        : 'Not available for these dates. Try other dates.',
                ]);
            }

            return Rental::create([
                'user_id' => $request->user()->id,
                'equipment_id' => $equipment->id,
                'quantity' => $data['quantity'],
                'start_date' => $data['start_date'],
                'end_date' => $data['end_date'],
                'status' => 'pending',
                'daily_rate' => $equipment->daily_rate,
                'total_price' => $equipment->daily_rate * $data['quantity'] * $days,
                'notes' => $data['notes'] ?? null,
            ]);
        });

        return redirect()->route('rentals.mine')
            ->with('success', "Request #{$rental->id} sent. We will confirm it shortly.");
    }

    public function cancel(Request $request, Rental $rental)
    {
        abort_unless($rental->user_id === $request->user()->id, 403);

        if (! in_array($rental->status, ['pending', 'approved'], true)) {
            return back()->with('error', 'This rental can no longer be cancelled.');
        }

        $rental->update(['status' => 'cancelled']);

        return back()->with('success', "Rental #{$rental->id} cancelled.");
    }
}
