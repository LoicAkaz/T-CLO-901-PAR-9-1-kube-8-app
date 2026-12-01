<?php

namespace App\Http\Controllers;

use App\Models\Equipment;
use App\Models\Rental;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Staff side of renting: review requests, hand out and take back equipment. */
class StockRentalController extends Controller
{
    public function index(Request $request)
    {
        $rentals = Rental::with(['equipment', 'user'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->boolean('overdue'), fn ($q) => $q->where('status', 'active')->whereDate('end_date', '<', today()))
            // open work first: pending, approved, active, then the rest
            ->orderByRaw("case status when 'pending' then 0 when 'active' then 1 when 'approved' then 2 else 3 end")
            ->latest()
            ->paginate(20)->withQueryString();

        return view('stock-rentals', [
            'rentals' => $rentals,
            'status' => $request->status,
            'overdue' => $request->boolean('overdue'),
        ]);
    }

    public function approve(Rental $rental)
    {
        return $this->guarded($rental, 'pending', function () use ($rental) {
            $equipment = Equipment::lockForUpdate()->findOrFail($rental->equipment_id);

            $available = $equipment->availableBetween($rental->start_date, $rental->end_date, $rental->id);
            if ($rental->quantity > $available) {
                throw ValidationException::withMessages([
                    'quantity' => "Only {$available} available for these dates; cannot approve {$rental->quantity}.",
                ]);
            }

            $rental->update(['status' => 'approved']);

            return "Rental #{$rental->id} approved.";
        });
    }

    public function reject(Request $request, Rental $rental)
    {
        $note = $request->validate(['staff_note' => ['nullable', 'string', 'max:2000']])['staff_note'] ?? null;

        return $this->guarded($rental, ['pending', 'approved'], function () use ($rental, $note) {
            $rental->update(['status' => 'rejected', 'staff_note' => $note]);

            return "Rental #{$rental->id} rejected.";
        });
    }

    /** Hand the equipment over: stock leaves the depot. */
    public function pickup(Rental $rental)
    {
        return $this->guarded($rental, 'approved', function () use ($rental) {
            $rental->equipment->recordMovement('out', $rental->quantity, "Rental #{$rental->id} – {$rental->user->name}");
            $rental->update(['status' => 'active', 'picked_up_at' => now()]);

            return "Rental #{$rental->id} handed over; stock updated.";
        });
    }

    /** Equipment is back: stock returns to the depot. */
    public function giveBack(Rental $rental)
    {
        return $this->guarded($rental, 'active', function () use ($rental) {
            $rental->equipment->recordMovement('in', $rental->quantity, "Rental #{$rental->id} returned – {$rental->user->name}");
            $rental->update(['status' => 'returned', 'returned_at' => now()]);

            return "Rental #{$rental->id} returned; stock updated.";
        });
    }

    /**
     * Run a status transition atomically, only from the expected state(s).
     * The rental row is re-read under a lock so two staff members cannot act twice.
     */
    private function guarded(Rental $rental, $from, \Closure $action)
    {
        try {
            $message = DB::transaction(function () use ($rental, $from, $action) {
                $fresh = Rental::lockForUpdate()->findOrFail($rental->id);

                if (! in_array($fresh->status, (array) $from, true)) {
                    throw ValidationException::withMessages([
                        'status' => "Rental #{$fresh->id} is already “" . Rental::STATUSES[$fresh->status] . '”.',
                    ]);
                }

                return $action->call($this);
            });
        } catch (ValidationException $e) {
            return back()->with('error', collect($e->errors())->flatten()->first());
        }

        return back()->with('success', $message);
    }
}
