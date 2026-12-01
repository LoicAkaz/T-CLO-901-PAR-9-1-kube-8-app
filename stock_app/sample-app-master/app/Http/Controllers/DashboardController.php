<?php

namespace App\Http\Controllers;

use App\Models\Equipment;
use App\Models\Rental;
use App\Models\StockMovement;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function stats(): array
    {
        $active = Equipment::where('status', '!=', 'retired');

        return [
            'references' => Equipment::count(),
            'units' => (int) (clone $active)->sum('quantity'),
            'stock_value' => (float) (clone $active)->sum(DB::raw('quantity * unit_cost')),
            'low_stock' => Equipment::lowStock()->count(),
            'out_of_stock' => Equipment::where('status', '!=', 'retired')->where('quantity', 0)->count(),
            'in_maintenance' => Equipment::where('status', 'maintenance')->count(),
            'rentals_pending' => Rental::where('status', 'pending')->count(),
            'rentals_active' => Rental::where('status', 'active')->count(),
            'rentals_overdue' => Rental::where('status', 'active')->whereDate('end_date', '<', today())->count(),
        ];
    }

    /** Data for the dashboard charts (all queries are DB-agnostic). */
    private function charts($byCategory): array
    {
        // 1. Stock in / out per day, last 30 days
        $start = today()->subDays(29);
        $flows = StockMovement::where('created_at', '>=', $start)->whereIn('type', ['in', 'out'])
            // opening stock is the initial load of an item, not a day-to-day flow
            ->where(fn ($q) => $q->whereNull('reference')->orWhere('reference', '!=', 'Opening stock'))
            ->selectRaw('date(created_at) as d, type, sum(quantity) as q')
            ->groupBy('d', 'type')->get()
            ->groupBy('d');

        $days = [];
        for ($i = 0; $i < 30; $i++) {
            $day = $start->copy()->addDays($i);
            $row = $flows->get($day->toDateString());
            $days[] = [
                'label' => $day->format('d M'),
                'in' => (int) optional($row?->firstWhere('type', 'in'))->q,
                'out' => (int) optional($row?->firstWhere('type', 'out'))->q,
            ];
        }

        // 2. Rental revenue per month (confirmed rentals), last 6 months
        $months = [];
        for ($i = 5; $i >= 0; $i--) {
            $m = today()->startOfMonth()->subMonths($i);
            $months[$m->format('Y-m')] = ['label' => $m->format('M'), 'revenue' => 0.0, 'count' => 0];
        }
        Rental::whereIn('status', ['approved', 'active', 'returned'])
            ->where('start_date', '>=', today()->startOfMonth()->subMonths(5))
            ->get(['start_date', 'total_price'])
            ->each(function ($r) use (&$months) {
                $k = $r->start_date->format('Y-m');
                if (isset($months[$k])) {
                    $months[$k]['revenue'] += (float) $r->total_price;
                    $months[$k]['count']++;
                }
            });

        // 3. Stock value by category: top 6 + "Other"
        $palette = ['#ffc400', '#1e252d', '#1c5fb0', '#17803f', '#c22b2b', '#7a4fb5', '#8a96a3'];
        $cats = $byCategory->filter(fn ($c) => $c->value > 0)->values();
        $donut = $cats->take(6)->map(fn ($c, $i) => ['label' => $c->category, 'value' => (float) $c->value, 'color' => $palette[$i]])->all();
        if ($cats->count() > 6) {
            $donut[] = ['label' => 'Other', 'value' => (float) $cats->slice(6)->sum('value'), 'color' => $palette[6]];
        }

        // 4. Most rented equipment
        $top = Rental::whereIn('status', ['approved', 'active', 'returned'])
            ->selectRaw('equipment_id, count(*) as rentals, sum(total_price) as revenue')
            ->groupBy('equipment_id')->orderByDesc('rentals')->orderByDesc('revenue')->limit(5)->get();
        $names = Equipment::whereIn('id', $top->pluck('equipment_id'))->pluck('name', 'id');
        $topRented = $top->map(fn ($t) => [
            'label' => $names[$t->equipment_id] ?? 'Deleted item',
            'value' => (int) $t->rentals,
            'note' => number_format($t->revenue, 2),
        ])->all();

        // 5. Rentals by status
        $counts = Rental::selectRaw('status, count(*) as c')->groupBy('status')->pluck('c', 'status');
        $statusColors = ['pending' => '#e0a100', 'approved' => '#1c5fb0', 'active' => '#17803f', 'returned' => '#8a96a3', 'rejected' => '#c22b2b', 'cancelled' => '#cdd3da'];
        $statuses = [];
        foreach (Rental::STATUSES as $key => $label) {
            if (($counts[$key] ?? 0) > 0) {
                $statuses[] = ['label' => $label, 'value' => (int) $counts[$key], 'color' => $statusColors[$key]];
            }
        }

        return compact('days', 'months', 'donut', 'topRented', 'statuses');
    }

    public function index()
    {
        $byCategory = Equipment::where('status', '!=', 'retired')
            ->select('category', DB::raw('count(*) as references_count'), DB::raw('sum(quantity) as units'), DB::raw('sum(quantity * unit_cost) as value'))
            ->groupBy('category')
            ->orderByDesc('value')
            ->get();

        return view('dashboard', [
            'stats' => $this->stats(),
            'lowStock' => Equipment::lowStock()->orderBy('quantity')->orderBy('name')->limit(8)->get(),
            'pendingRentals' => Rental::with(['equipment', 'user'])->where('status', 'pending')->oldest()->limit(5)->get(),
            'recent' => StockMovement::with('equipment')->latest()->limit(8)->get(),
            'byCategory' => $byCategory,
            'charts' => $this->charts($byCategory),
        ]);
    }

    public function summary()
    {
        return response()->json($this->stats(), 200);
    }
}
