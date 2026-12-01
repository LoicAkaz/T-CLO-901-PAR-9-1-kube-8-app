<?php

namespace Tests\Feature;

use App\Models\Equipment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EquipmentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // The stock area is staff-only, so every test here runs as staff.
        $staff = new User(['name' => 'Staff', 'email' => 'staff@test.dev', 'password' => 'x']);
        $staff->role = 'staff';
        $staff->save();
        $this->actingAs($staff);
    }

    private function make(array $over = []): Equipment
    {
        return Equipment::create($over + [
            'name' => 'Test drill', 'sku' => 'T-1', 'category' => 'Power tools', 'unit' => 'unit',
            'quantity' => 10, 'min_quantity' => 3, 'unit_cost' => 100, 'status' => 'available',
        ]);
    }

    private function payload(array $over = []): array
    {
        return $over + [
            'name' => 'Hard hat', 'sku' => 'PPE-1', 'category' => 'Safety gear (PPE)', 'unit' => 'unit',
            'quantity' => 25, 'min_quantity' => 10, 'unit_cost' => 9.5, 'status' => 'available', 'rentable' => '0',
        ];
    }

    /** @test */
    public function pages_load()
    {
        $e = $this->make();

        $this->get('/stock')->assertOk();
        $this->get('/stock/equipment')->assertOk()->assertSee('Test drill');
        $this->get('/stock/equipment/create')->assertOk();
        $this->get("/stock/equipment/{$e->id}")->assertOk();
        $this->get("/stock/equipment/{$e->id}/edit")->assertOk();
        $this->get('/stock/movements')->assertOk();
        $this->get('/stock/rentals')->assertOk();
    }

    /** @test */
    public function create_form_uses_choice_pills_not_dropdowns_for_its_options()
    {
        $html = $this->get('/stock/equipment/create')->assertOk()->getContent();

        $this->assertStringNotContainsString('<select', $html);
        $this->assertStringContainsString('name="status"', $html);
        $this->assertStringContainsString('type="radio"', $html);
    }

    /** @test */
    public function edit_form_preselects_the_saved_choices()
    {
        $e = $this->make(['status' => 'maintenance', 'unit' => 'set', 'category' => 'Electrical', 'rentable' => true, 'daily_rate' => 9]);

        $html = $this->get("/stock/equipment/{$e->id}/edit")->assertOk()->getContent();

        $this->assertStringNotContainsString('@checked', $html); // directive must be compiled, not printed
        foreach (['status" value="maintenance"', 'unit" value="set"', 'category" value="Electrical"', 'rentable" value="1"'] as $needle) {
            $this->assertMatchesRegularExpression('/name="' . preg_quote($needle, '/') . '\s+checked/', $html, "$needle should be pre-selected");
        }
    }

    /** @test */
    public function filters_keep_their_selected_option()
    {
        $this->make();

        $html = $this->get('/stock/equipment?category=Power+tools&status=available')->getContent();

        $this->assertStringNotContainsString('@selected', $html);
        $this->assertMatchesRegularExpression('/value="Power tools"\s+selected/', $html);
    }

    /** @test */
    public function creating_equipment_records_opening_stock()
    {
        $this->post('/stock/equipment', $this->payload())->assertRedirect();

        $e = Equipment::where('sku', 'PPE-1')->firstOrFail();
        $this->assertSame(25, $e->quantity);
        $this->assertDatabaseHas('stock_movements', ['equipment_id' => $e->id, 'type' => 'in', 'balance_after' => 25]);
    }

    /** @test */
    public function sku_must_be_unique()
    {
        $this->make();

        $this->post('/stock/equipment', $this->payload(['sku' => 'T-1']))->assertSessionHasErrors('sku');
    }

    /** @test */
    public function stock_in_and_out_update_balance()
    {
        $e = $this->make();

        $this->post("/stock/equipment/{$e->id}/movements", ['type' => 'in', 'quantity' => 5])->assertSessionDoesntHaveErrors();
        $this->assertSame(15, $e->fresh()->quantity);

        $this->post("/stock/equipment/{$e->id}/movements", ['type' => 'out', 'quantity' => 4, 'reference' => 'Site A'])->assertSessionDoesntHaveErrors();
        $this->assertSame(11, $e->fresh()->quantity);
        $this->assertDatabaseHas('stock_movements', ['equipment_id' => $e->id, 'type' => 'out', 'balance_after' => 11]);
    }

    /** @test */
    public function cannot_remove_more_than_in_stock()
    {
        $e = $this->make();

        $this->post("/stock/equipment/{$e->id}/movements", ['type' => 'out', 'quantity' => 11])->assertSessionHasErrors('quantity');
        $this->assertSame(10, $e->fresh()->quantity);
        $this->assertDatabaseCount('stock_movements', 0);
    }

    /** @test */
    public function adjustment_sets_counted_quantity()
    {
        $e = $this->make();

        $this->post("/stock/equipment/{$e->id}/movements", ['type' => 'adjust', 'quantity' => 7, 'note' => 'Recount']);
        $this->assertSame(7, $e->fresh()->quantity);
    }

    /** @test */
    public function low_stock_is_detected()
    {
        $this->make(['sku' => 'OK', 'quantity' => 10]);
        $low = $this->make(['sku' => 'LOW', 'quantity' => 3]);

        $this->assertSame([$low->id], Equipment::lowStock()->pluck('id')->all());
    }

    /** @test */
    public function json_api_works_for_staff()
    {
        $this->make();

        $this->getJson('/stock/api/equipment')->assertOk()->assertJsonFragment(['sku' => 'T-1']);
        $this->getJson('/stock/api/summary')->assertOk()->assertJsonStructure(['references', 'units', 'stock_value', 'low_stock']);
        $this->getJson('/stock/api/movements')->assertOk();
    }

    /** @test */
    public function deleting_equipment_removes_it()
    {
        $e = $this->make();

        $this->delete("/stock/equipment/{$e->id}")->assertRedirect('/stock/equipment');
        $this->assertDatabaseMissing('equipment', ['id' => $e->id]);
    }
}
