<?php

namespace Database\Seeders;

use App\Models\Equipment;
use App\Models\StockMovement;
use Illuminate\Database\Seeder;

class EquipmentSeeder extends Seeder
{
    public function run()
    {
        // Daily rental rates for items we hire out (sku => rate). Everything else is sale-only.
        $rates = ['PT-0001' => 35, 'PT-0002' => 18, 'PT-0003' => 22, 'CM-0001' => 45, 'HM-0001' => 85, 'HM-0002' => 320, 'SC-0001' => 1.5, 'SC-0002' => 1.2, 'LH-0001' => 28, 'LH-0002' => 6, 'PPE-0002' => 5, 'EL-0001' => 4, 'EL-0002' => 22, 'HT-0001' => 3];

        if (Equipment::exists()) {
            // Existing stock is never overwritten; only add rental rates that are still unset.
            foreach ($rates as $sku => $rate) {
                Equipment::where('sku', $sku)->where('daily_rate', 0)
                    ->update(['rentable' => true, 'daily_rate' => $rate]);
            }

            return;
        }

        // name, sku, category, unit, qty, min, cost, location, supplier, status
        $rows = [
            ['Hilti TE 30 rotary hammer', 'PT-0001', 'Power tools', 'unit', 8, 3, 649.00, 'Depot A – rack B2', 'Hilti', 'available'],
            ['Makita 18V angle grinder', 'PT-0002', 'Power tools', 'unit', 2, 4, 189.90, 'Depot A – rack B3', 'Makita', 'available'],
            ['Bosch GBH 2-26 drill', 'PT-0003', 'Power tools', 'unit', 12, 5, 219.00, 'Depot A – rack B2', 'Bosch', 'available'],
            ['Concrete mixer 160 L', 'CM-0001', 'Concrete & masonry', 'unit', 4, 2, 780.00, 'Yard – zone 2', 'Altrad', 'available'],
            ['Portland cement 35 kg', 'CM-0002', 'Concrete & masonry', 'bag', 240, 100, 7.80, 'Warehouse – bay 1', 'Lafarge', 'available'],
            ['Plate compactor 90 kg', 'HM-0001', 'Heavy machinery', 'unit', 3, 1, 2450.00, 'Yard – zone 1', 'Wacker Neuson', 'available'],
            ['Mini excavator 1.8 t', 'HM-0002', 'Heavy machinery', 'unit', 1, 1, 24500.00, 'Yard – zone 1', 'Kubota', 'maintenance'],
            ['Scaffold frame 2 m', 'SC-0001', 'Scaffolding & formwork', 'unit', 180, 60, 38.50, 'Yard – zone 3', 'Layher', 'available'],
            ['Adjustable steel prop 3 m', 'SC-0002', 'Scaffolding & formwork', 'unit', 45, 50, 21.00, 'Yard – zone 3', 'Layher', 'available'],
            ['Chain hoist 1 t', 'LH-0001', 'Lifting & handling', 'unit', 6, 2, 310.00, 'Depot B', 'Yale', 'available'],
            ['Lifting sling 3 m', 'LH-0002', 'Lifting & handling', 'unit', 0, 6, 54.00, 'Depot B', 'Yale', 'available'],
            ['Hard hat', 'PPE-0001', 'Safety gear (PPE)', 'unit', 75, 40, 9.50, 'Warehouse – bay 2', 'JSP', 'available'],
            ['Safety harness', 'PPE-0002', 'Safety gear (PPE)', 'unit', 14, 15, 79.00, 'Warehouse – bay 2', 'Petzl', 'available'],
            ['Safety boots S3 (pair)', 'PPE-0003', 'Safety gear (PPE)', 'unit', 52, 30, 46.00, 'Warehouse – bay 2', 'Caterpillar', 'available'],
            ['Extension cable 25 m', 'EL-0001', 'Electrical', 'unit', 20, 8, 42.00, 'Depot A – rack C1', 'Legrand', 'available'],
            ['Site distribution board', 'EL-0002', 'Electrical', 'unit', 5, 2, 360.00, 'Depot A – rack C2', 'Schneider', 'available'],
            ['Cutting discs 125 mm', 'CO-0001', 'Consumables', 'box', 10, 12, 28.00, 'Warehouse – bay 3', 'Bosch', 'available'],
            ['Rebar 12 mm × 6 m', 'CO-0002', 'Concrete & masonry', 'unit', 600, 200, 8.90, 'Yard – zone 4', 'ArcelorMittal', 'available'],
            ['Spirit level 120 cm', 'HT-0001', 'Hand tools', 'unit', 18, 6, 24.00, 'Depot A – rack A1', 'Stanley', 'available'],
            ['Old cement mixer 120 L', 'CM-0099', 'Concrete & masonry', 'unit', 1, 0, 150.00, 'Yard – zone 2', null, 'retired'],
        ];

        foreach ($rows as [$name, $sku, $cat, $unit, $qty, $min, $cost, $loc, $sup, $status]) {
            $e = Equipment::create([
                'name' => $name, 'sku' => $sku, 'category' => $cat, 'unit' => $unit,
                'quantity' => $qty, 'min_quantity' => $min, 'unit_cost' => $cost,
                'location' => $loc, 'supplier' => $sup, 'status' => $status,
                'rentable' => isset($rates[$sku]), 'daily_rate' => $rates[$sku] ?? 0,
            ]);

            if ($qty > 0) {
                StockMovement::create([
                    'equipment_id' => $e->id, 'type' => 'in', 'quantity' => $qty,
                    'balance_after' => $qty, 'reference' => 'Opening stock',
                ]);
            }
        }
    }
}
