<?php

namespace Tests\Feature;

use App\Models\Equipment;
use App\Models\Rental;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class TeamTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role, string $email): User
    {
        $u = new User(['name' => ucfirst($role) . ' ' . $email, 'email' => $email, 'password' => Hash::make('old-password')]);
        $u->role = $role;
        $u->save();

        return $u;
    }

    /** @test */
    public function only_staff_can_open_team_pages()
    {
        $this->get('/stock/team')->assertRedirect('/login');

        $this->actingAs($this->user('customer', 'c@test.dev'));
        $this->get('/stock/team')->assertForbidden();
        $this->get('/stock/team/create')->assertForbidden();
        $this->post('/stock/team', ['name' => 'X', 'email' => 'x@test.dev', 'password' => 'password123'])->assertForbidden();
        $this->assertDatabaseMissing('users', ['email' => 'x@test.dev']);
    }

    /** @test */
    public function customer_cannot_promote_themselves()
    {
        $c = $this->user('customer', 'c@test.dev');

        $this->actingAs($c)->put("/stock/team/{$c->id}", ['name' => 'C', 'email' => 'c@test.dev', 'role' => 'staff'])->assertForbidden();
        $this->assertSame('customer', $c->fresh()->role);
    }

    /** @test */
    public function staff_can_list_filter_and_search_accounts()
    {
        $staff = $this->user('staff', 's@test.dev');
        $this->user('staff', 'zed@test.dev'); // not the signed-in user, so it only appears in the list
        $this->user('customer', 'alice@test.dev');

        $this->actingAs($staff)->get('/stock/team')->assertOk()->assertSee('alice@test.dev')->assertSee('zed@test.dev');
        $this->get('/stock/team?role=staff')->assertOk()->assertSee('zed@test.dev')->assertDontSee('alice@test.dev');
        $this->get('/stock/team?role=customer')->assertOk()->assertSee('alice@test.dev')->assertDontSee('zed@test.dev');
        $this->get('/stock/team?q=alice')->assertOk()->assertSee('alice@test.dev')->assertDontSee('zed@test.dev');
    }

    /** @test */
    public function staff_can_create_a_staff_account_that_can_log_in()
    {
        $this->actingAs($this->user('staff', 's@test.dev'));

        $this->post('/stock/team', ['name' => 'New Staffer', 'email' => 'new@test.dev', 'password' => 'a-strong-pass'])
            ->assertRedirect('/stock/team');

        $new = User::where('email', 'new@test.dev')->firstOrFail();
        $this->assertSame('staff', $new->role);
        $this->assertNotSame('a-strong-pass', $new->password); // stored hashed
        $this->assertTrue(Hash::check('a-strong-pass', $new->password));

        $this->post('/logout');
        $this->post('/login', ['email' => 'new@test.dev', 'password' => 'a-strong-pass'])->assertRedirect('/stock');
    }

    /** @test */
    public function creating_validates_input_and_ignores_a_posted_role()
    {
        $this->actingAs($this->user('staff', 's@test.dev'));

        $this->post('/stock/team', ['name' => '', 'email' => 's@test.dev', 'password' => 'short'])
            ->assertSessionHasErrors(['name', 'email', 'password']);

        $this->post('/stock/team', ['name' => 'Y', 'email' => 'y@test.dev', 'password' => 'long-enough-1', 'role' => 'customer']);
        $this->assertSame('staff', User::where('email', 'y@test.dev')->first()->role); // create form always makes staff
    }

    /** @test */
    public function staff_can_promote_a_customer_and_reset_a_password()
    {
        $staff = $this->user('staff', 's@test.dev');
        $cust = $this->user('customer', 'c@test.dev');
        $this->actingAs($staff);

        $this->put("/stock/team/{$cust->id}", ['name' => 'Cee', 'email' => 'c@test.dev', 'role' => 'staff', 'password' => 'brand-new-pass'])
            ->assertRedirect('/stock/team');

        $cust->refresh();
        $this->assertSame('staff', $cust->role);
        $this->assertSame('Cee', $cust->name);
        $this->assertTrue(Hash::check('brand-new-pass', $cust->password));
    }

    /** @test */
    public function blank_password_keeps_the_existing_one()
    {
        $staff = $this->user('staff', 's@test.dev');
        $cust = $this->user('customer', 'c@test.dev');

        $this->actingAs($staff)->put("/stock/team/{$cust->id}", ['name' => 'C', 'email' => 'c@test.dev', 'role' => 'customer', 'password' => ''])
            ->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check('old-password', $cust->fresh()->password));
    }

    /** @test */
    public function invalid_roles_and_duplicate_emails_are_rejected()
    {
        $staff = $this->user('staff', 's@test.dev');
        $cust = $this->user('customer', 'c@test.dev');
        $this->actingAs($staff);

        $this->put("/stock/team/{$cust->id}", ['name' => 'C', 'email' => 'c@test.dev', 'role' => 'superadmin'])->assertSessionHasErrors('role');
        $this->put("/stock/team/{$cust->id}", ['name' => 'C', 'email' => 's@test.dev', 'role' => 'customer'])->assertSessionHasErrors('email');
        $this->assertSame('customer', $cust->fresh()->role);
    }

    /** @test */
    public function staff_cannot_remove_their_own_access()
    {
        $a = $this->user('staff', 'a@test.dev');
        $this->user('staff', 'b@test.dev'); // another staff exists, self-demotion is still blocked

        $this->actingAs($a)->put("/stock/team/{$a->id}", ['name' => 'A', 'email' => 'a@test.dev', 'role' => 'customer'])
            ->assertSessionHasErrors('role');
        $this->assertSame('staff', $a->fresh()->role);
    }

    /** @test */
    public function staff_can_demote_another_staff_member()
    {
        $a = $this->user('staff', 'a@test.dev');
        $b = $this->user('staff', 'b@test.dev');

        $this->actingAs($a)->put("/stock/team/{$b->id}", ['name' => 'B', 'email' => 'b@test.dev', 'role' => 'customer'])->assertSessionHasNoErrors();
        $this->assertSame('customer', $b->fresh()->role);

        // demoted user loses access immediately
        $this->actingAs($b->fresh())->get('/stock')->assertForbidden();
    }

    /** @test */
    public function dashboard_renders_all_charts_with_data()
    {
        $staff = $this->user('staff', 's@test.dev');
        $cust = $this->user('customer', 'c@test.dev');
        $e = Equipment::create(['name' => 'Mixer', 'sku' => 'M-1', 'category' => 'Concrete & masonry', 'unit' => 'unit',
            'quantity' => 10, 'min_quantity' => 1, 'unit_cost' => 100, 'status' => 'available', 'rentable' => true, 'daily_rate' => 20]);
        $e->recordMovement('in', 5, 'Delivery');
        $e->recordMovement('out', 3, 'Site A');
        Rental::create(['user_id' => $cust->id, 'equipment_id' => $e->id, 'quantity' => 1, 'start_date' => today(), 'end_date' => today()->addDay(),
            'status' => 'approved', 'daily_rate' => 20, 'total_price' => 40]);

        $html = $this->actingAs($staff)->get('/stock')->assertOk()->getContent();

        $this->assertStringContainsString('Units received and issued per day', $html);
        $this->assertStringContainsString('Rental revenue per month', $html);
        $this->assertStringContainsString('Share of stock value by category', $html);
        $this->assertStringContainsString('Most rented equipment', $html);
        $this->assertStringContainsString('Number of rentals per status', $html);
        $this->assertStringContainsString('Mixer', $html);
        $this->assertSame(2, StockMovement::count());
    }

    /** @test */
    public function opening_stock_is_not_counted_as_daily_flow()
    {
        $staff = $this->user('staff', 's@test.dev');
        $e = Equipment::create(['name' => 'Cable', 'sku' => 'C-1', 'category' => 'Electrical', 'unit' => 'unit',
            'quantity' => 0, 'min_quantity' => 0, 'unit_cost' => 1, 'status' => 'available']);
        $e->recordMovement('in', 5000, 'Opening stock');

        $this->actingAs($staff)->get('/stock')->assertOk()->assertSee('No stock movements in the last 30 days');
    }

    /** @test */
    public function dashboard_and_equipment_page_survive_having_no_data()
    {
        $staff = $this->user('staff', 's@test.dev');
        $e = Equipment::create(['name' => 'Lonely', 'sku' => 'L-1', 'category' => 'Other', 'unit' => 'unit',
            'quantity' => 0, 'min_quantity' => 0, 'unit_cost' => 0, 'status' => 'available']);

        $this->actingAs($staff)->get('/stock')->assertOk()->assertSee('No stock movements in the last 30 days');
        $this->get("/stock/equipment/{$e->id}")->assertOk()->assertDontSee('Stock level');
    }

    /** @test */
    public function equipment_page_shows_stock_level_chart_after_two_movements()
    {
        $staff = $this->user('staff', 's@test.dev');
        $e = Equipment::create(['name' => 'Drill', 'sku' => 'D-1', 'category' => 'Power tools', 'unit' => 'unit',
            'quantity' => 5, 'min_quantity' => 1, 'unit_cost' => 10, 'status' => 'available']);
        $e->recordMovement('in', 5);
        $e->recordMovement('out', 2);

        $this->actingAs($staff)->get("/stock/equipment/{$e->id}")->assertOk()
            ->assertSee('Stock level of Drill after each recent movement');
    }
}
