<?php

namespace Tests\Feature;

use App\Models\Equipment;
use App\Models\Rental;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RentalTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role, string $email): User
    {
        $u = new User(['name' => ucfirst($role), 'email' => $email, 'password' => 'x']);
        $u->role = $role;
        $u->save();

        return $u;
    }

    private function item(array $over = []): Equipment
    {
        return Equipment::create($over + [
            'name' => 'Mixer', 'sku' => 'M-1', 'category' => 'Concrete & masonry', 'unit' => 'unit',
            'quantity' => 5, 'min_quantity' => 1, 'unit_cost' => 500, 'status' => 'available',
            'rentable' => true, 'daily_rate' => 40,
        ]);
    }

    private function request(User $u, Equipment $e, array $over = [])
    {
        return $this->actingAs($u)->post('/rentals', $over + [
            'equipment_id' => $e->id, 'quantity' => 2,
            'start_date' => today()->addDay()->toDateString(), 'end_date' => today()->addDays(3)->toDateString(),
        ]);
    }

    /** @test */
    public function catalogue_lists_only_rentable_available_items()
    {
        $this->item(['name' => 'Visible mixer']);
        $this->item(['name' => 'Sale only', 'sku' => 'S-1', 'rentable' => false]);
        $this->item(['name' => 'Broken one', 'sku' => 'B-1', 'status' => 'maintenance']);

        $this->get('/catalog')->assertOk()->assertSee('Visible mixer')->assertDontSee('Sale only')->assertDontSee('Broken one');
        $this->get('/catalog/' . Equipment::where('sku', 'S-1')->first()->id)->assertNotFound();
    }

    /** @test */
    public function customer_requests_a_rental_with_server_side_price()
    {
        $customer = $this->user('customer', 'c@test.dev');
        $e = $this->item();

        $this->request($customer, $e, ['total_price' => 1])->assertRedirect('/my-rentals'); // client price ignored

        $r = Rental::firstOrFail();
        $this->assertSame('pending', $r->status);
        $this->assertSame(3, $r->days);
        $this->assertEquals(240.00, (float) $r->total_price); // 40 × 2 units × 3 days
        $this->assertSame(5, $e->fresh()->quantity); // stock untouched until hand-over
    }

    /** @test */
    public function guests_cannot_rent()
    {
        $e = $this->item();

        $this->post('/rentals', ['equipment_id' => $e->id, 'quantity' => 1, 'start_date' => today()->toDateString(), 'end_date' => today()->toDateString()])
            ->assertRedirect('/login');
        $this->assertSame(0, Rental::count());
    }

    /** @test */
    public function rental_validation()
    {
        $c = $this->user('customer', 'c@test.dev');
        $e = $this->item();

        $this->request($c, $e, ['start_date' => today()->subDay()->toDateString()])->assertSessionHasErrors('start_date');
        $this->request($c, $e, ['end_date' => today()->toDateString(), 'start_date' => today()->addDays(2)->toDateString()])->assertSessionHasErrors('end_date');
        $this->request($c, $e, ['quantity' => 6])->assertSessionHasErrors('quantity');
        $this->request($c, $e, ['quantity' => 0])->assertSessionHasErrors('quantity');
        $this->request($c, $e, ['end_date' => today()->addDays(200)->toDateString()])->assertSessionHasErrors('end_date');
        $this->assertSame(0, Rental::count());

        $not = $this->item(['sku' => 'N-1', 'rentable' => false]);
        $this->request($c, $not)->assertSessionHasErrors('equipment_id');
    }

    /** @test */
    public function approved_rentals_reserve_stock_for_overlapping_dates()
    {
        $a = $this->user('customer', 'a@test.dev');
        $b = $this->user('customer', 'b@test.dev');
        $staff = $this->user('staff', 's@test.dev');
        $e = $this->item();

        $this->request($a, $e, ['quantity' => 4]);
        $this->actingAs($staff)->post('/stock/rentals/' . Rental::first()->id . '/approve')->assertSessionHas('success');

        // only 1 left for the same dates
        $this->request($b, $e, ['quantity' => 2])->assertSessionHasErrors('quantity');
        $this->request($b, $e, ['quantity' => 1])->assertSessionDoesntHaveErrors();
        // other dates are free
        $this->request($b, $e, ['quantity' => 5, 'start_date' => today()->addDays(10)->toDateString(), 'end_date' => today()->addDays(11)->toDateString()])
            ->assertSessionDoesntHaveErrors();
    }

    /** @test */
    public function staff_cannot_over_approve()
    {
        $a = $this->user('customer', 'a@test.dev');
        $b = $this->user('customer', 'b@test.dev');
        $staff = $this->user('staff', 's@test.dev');
        $e = $this->item();

        $this->request($a, $e, ['quantity' => 4]);
        $this->request($b, $e, ['quantity' => 4]); // both pending, both fit on their own
        [$r1, $r2] = Rental::orderBy('id')->get();

        $this->actingAs($staff)->post("/stock/rentals/{$r1->id}/approve");
        $this->actingAs($staff)->post("/stock/rentals/{$r2->id}/approve")->assertSessionHas('error');

        $this->assertSame('approved', $r1->fresh()->status);
        $this->assertSame('pending', $r2->fresh()->status);
    }

    /** @test */
    public function full_lifecycle_moves_stock_and_logs_it()
    {
        $c = $this->user('customer', 'c@test.dev');
        $staff = $this->user('staff', 's@test.dev');
        $e = $this->item();

        $this->request($c, $e, ['quantity' => 2]);
        $r = Rental::first();

        $this->actingAs($staff);
        // cannot skip steps
        $this->post("/stock/rentals/{$r->id}/pickup")->assertSessionHas('error');
        $this->post("/stock/rentals/{$r->id}/return")->assertSessionHas('error');

        $this->post("/stock/rentals/{$r->id}/approve");
        $this->post("/stock/rentals/{$r->id}/pickup")->assertSessionHas('success');
        $this->assertSame('active', $r->fresh()->status);
        $this->assertSame(3, $e->fresh()->quantity);
        $this->assertDatabaseHas('stock_movements', ['equipment_id' => $e->id, 'type' => 'out', 'quantity' => 2, 'balance_after' => 3]);

        // a second click must not take stock twice
        $this->post("/stock/rentals/{$r->id}/pickup")->assertSessionHas('error');
        $this->assertSame(3, $e->fresh()->quantity);

        $this->post("/stock/rentals/{$r->id}/return")->assertSessionHas('success');
        $this->assertSame('returned', $r->fresh()->status);
        $this->assertSame(5, $e->fresh()->quantity);
        $this->assertDatabaseHas('stock_movements', ['equipment_id' => $e->id, 'type' => 'in', 'balance_after' => 5]);
    }

    /** @test */
    public function customers_can_cancel_only_their_own_open_rentals()
    {
        $a = $this->user('customer', 'a@test.dev');
        $b = $this->user('customer', 'b@test.dev');
        $e = $this->item();

        $this->request($a, $e);
        $r = Rental::first();

        $this->actingAs($b)->post("/rentals/{$r->id}/cancel")->assertForbidden();
        $this->assertSame('pending', $r->fresh()->status);

        $this->actingAs($a)->post("/rentals/{$r->id}/cancel")->assertSessionHas('success');
        $this->assertSame('cancelled', $r->fresh()->status);
    }

    /** @test */
    public function customers_cannot_run_staff_actions()
    {
        $c = $this->user('customer', 'c@test.dev');
        $e = $this->item();
        $this->request($c, $e);
        $r = Rental::first();

        $this->actingAs($c)->post("/stock/rentals/{$r->id}/approve")->assertForbidden();
        $this->assertSame('pending', $r->fresh()->status);
    }

    /** @test */
    public function equipment_with_rental_history_cannot_be_deleted()
    {
        $c = $this->user('customer', 'c@test.dev');
        $staff = $this->user('staff', 's@test.dev');
        $e = $this->item();
        $this->request($c, $e);

        $this->actingAs($staff)->delete("/stock/equipment/{$e->id}")->assertSessionHas('error');
        $this->assertDatabaseHas('equipment', ['id' => $e->id]);
    }

    /** @test */
    public function my_rentals_shows_only_own_rentals()
    {
        $a = $this->user('customer', 'a@test.dev');
        $b = $this->user('customer', 'b@test.dev');
        $this->request($a, $this->item(['name' => 'Alpha mixer']));
        $this->request($b, $this->item(['name' => 'Bravo mixer', 'sku' => 'M-2']));

        $this->actingAs($a)->get('/my-rentals')->assertOk()->assertSee('Alpha mixer')->assertDontSee('Bravo mixer');
    }

    /** @test */
    public function staff_can_create_rentable_equipment_with_a_rate()
    {
        $staff = $this->user('staff', 's@test.dev');
        $base = ['name' => 'Saw', 'sku' => 'SAW-1', 'category' => 'Power tools', 'unit' => 'unit', 'quantity' => 3,
            'min_quantity' => 1, 'unit_cost' => 90, 'status' => 'available'];

        $this->actingAs($staff)->post('/stock/equipment', $base + ['rentable' => '1'])->assertSessionHasErrors('daily_rate');
        $this->post('/stock/equipment', $base + ['rentable' => '1', 'daily_rate' => '12.50'])->assertSessionDoesntHaveErrors();

        $e = Equipment::where('sku', 'SAW-1')->firstOrFail();
        $this->assertTrue($e->rentable);
        $this->assertEquals(12.5, (float) $e->daily_rate);
    }
}
