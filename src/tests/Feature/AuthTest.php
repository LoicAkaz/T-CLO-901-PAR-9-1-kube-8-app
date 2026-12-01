<?php

namespace Tests\Feature;

use App\Models\Equipment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role = 'customer', string $email = null): User
    {
        $u = new User(['name' => ucfirst($role), 'email' => $email ?? "$role@test.dev", 'password' => bcrypt('secret-pass')]);
        $u->role = $role;
        $u->save();

        return $u;
    }

    /** @test */
    public function public_site_pages_are_open_to_everyone()
    {
        foreach (['/', '/services', '/about', '/contact', '/catalog', '/login', '/register'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    /** @test */
    public function guests_are_sent_to_login_for_stock_area()
    {
        foreach (['/stock', '/stock/equipment', '/stock/equipment/create', '/stock/movements', '/stock/rentals', '/stock/api/summary'] as $url) {
            $this->get($url)->assertRedirect('/login');
        }
    }

    /** @test */
    public function customers_cannot_access_or_change_stock()
    {
        $customer = $this->user('customer');
        $item = Equipment::create(['name' => 'Drill', 'sku' => 'D-1', 'category' => 'Power tools', 'unit' => 'unit', 'quantity' => 5, 'min_quantity' => 1, 'unit_cost' => 10, 'status' => 'available']);

        $this->actingAs($customer);
        $this->get('/stock')->assertForbidden();
        $this->get('/stock/equipment')->assertForbidden();
        $this->post("/stock/equipment/{$item->id}/movements", ['type' => 'out', 'quantity' => 1])->assertForbidden();
        $this->post('/stock/equipment', ['name' => 'X'])->assertForbidden();
        $this->delete("/stock/equipment/{$item->id}")->assertForbidden();
        $this->get('/stock/api/equipment')->assertForbidden();

        $this->assertSame(5, $item->fresh()->quantity);
    }

    /** @test */
    public function staff_can_access_stock()
    {
        $this->actingAs($this->user('staff'));

        $this->get('/stock')->assertOk();
        $this->get('/stock/rentals')->assertOk();
    }

    /** @test */
    public function login_redirects_by_role_and_rejects_bad_passwords()
    {
        $this->user('staff');
        $this->user('customer');

        $this->post('/login', ['email' => 'staff@test.dev', 'password' => 'wrong'])->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->post('/login', ['email' => 'staff@test.dev', 'password' => 'secret-pass'])->assertRedirect('/stock');
        $this->post('/logout');
        $this->post('/login', ['email' => 'customer@test.dev', 'password' => 'secret-pass'])->assertRedirect('/my-rentals');
    }

    /** @test */
    public function login_only_follows_safe_relative_redirects()
    {
        $this->user('customer');

        $this->post('/login', ['email' => 'customer@test.dev', 'password' => 'secret-pass', 'next' => 'https://evil.example'])
            ->assertRedirect('/my-rentals');
        $this->post('/logout');
        $this->post('/login', ['email' => 'customer@test.dev', 'password' => 'secret-pass', 'next' => '//evil.example'])
            ->assertRedirect('/my-rentals');
        $this->post('/logout');
        $this->post('/login', ['email' => 'customer@test.dev', 'password' => 'secret-pass', 'next' => '/catalog/1'])
            ->assertRedirect('/catalog/1');
    }

    /** @test */
    public function registration_creates_a_customer_and_cannot_set_role()
    {
        $this->post('/register', [
            'name' => 'Eve', 'email' => 'eve@test.dev', 'password' => 'long-enough-1', 'password_confirmation' => 'long-enough-1',
            'role' => 'staff', // must be ignored
        ])->assertRedirect('/my-rentals');

        $eve = User::where('email', 'eve@test.dev')->firstOrFail();
        $this->assertSame('customer', $eve->role);
        $this->assertFalse($eve->isStaff());
        $this->assertAuthenticatedAs($eve);
        $this->get('/stock')->assertForbidden();
    }

    /** @test */
    public function registration_validates_input()
    {
        $this->user('customer');

        $this->post('/register', ['name' => 'A', 'email' => 'customer@test.dev', 'password' => 'short', 'password_confirmation' => 'nope'])
            ->assertSessionHasErrors(['email', 'password']);
    }

    /** @test */
    public function login_is_rate_limited()
    {
        $this->user('customer');

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => 'customer@test.dev', 'password' => 'bad']);
        }

        // even the correct password is refused once the limit is hit
        $this->post('/login', ['email' => 'customer@test.dev', 'password' => 'secret-pass'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }
}
