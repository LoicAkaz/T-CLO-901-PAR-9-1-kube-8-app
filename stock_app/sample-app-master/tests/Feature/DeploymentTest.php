<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/** Behaviour the Helm / Kubernetes deployment relies on. */
class DeploymentTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function forwarded_headers_are_ignored_unless_proxies_are_trusted()
    {
        $html = $this->withHeaders(['X-Forwarded-Proto' => 'https', 'X-Forwarded-Host' => 'stock.example.com'])
            ->get('/login')->getContent();

        $this->assertStringNotContainsString('https://stock.example.com', $html);
    }

    /** @test */
    public function generated_urls_use_https_behind_a_trusted_ingress()
    {
        config(['app.trusted_proxies' => '*']);

        $html = $this->withHeaders(['X-Forwarded-Proto' => 'https', 'X-Forwarded-Host' => 'stock.example.com', 'X-Forwarded-Port' => '443'])
            ->get('/login')->getContent();

        $this->assertStringContainsString('action="https://stock.example.com/login"', $html);
    }

    /** @test */
    public function session_and_cache_tables_exist_for_multi_replica_deployments()
    {
        $this->assertTrue(Schema::hasTable('sessions'));
        $this->assertTrue(Schema::hasTable('cache'));
    }

    /** @test */
    public function login_works_with_database_sessions()
    {
        config(['session.driver' => 'database']);
        $u = new User(['name' => 'S', 'email' => 's@test.dev', 'password' => bcrypt('secret-pass')]);
        $u->role = 'staff';
        $u->save();

        $this->post('/login', ['email' => 's@test.dev', 'password' => 'secret-pass'])->assertRedirect('/stock');
        $this->assertSame(1, DB::table('sessions')->count());
        $this->get('/stock')->assertOk();
    }

    /** @test */
    public function login_throttling_is_shared_through_the_database_cache()
    {
        config(['cache.default' => 'database']);
        // the rate limiter is built at boot; rebuild it so it picks up the database store (as CACHE_DRIVER=database would)
        $this->app->forgetInstance(\Illuminate\Cache\RateLimiter::class);
        RateLimiter::clearResolvedInstances();
        $u = new User(['name' => 'C', 'email' => 'c@test.dev', 'password' => bcrypt('secret-pass')]);
        $u->save();

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => 'c@test.dev', 'password' => 'bad']);
        }

        $this->assertGreaterThan(0, DB::table('cache')->count()); // counters live in the DB, not in one pod's memory
        $this->post('/login', ['email' => 'c@test.dev', 'password' => 'secret-pass'])->assertSessionHasErrors('email');
    }
}
