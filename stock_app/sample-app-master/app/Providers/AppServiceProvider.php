<?php

namespace App\Providers;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        //
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        // @checked / @selected only exist from Laravel 9; this project runs Laravel 8.
        Blade::directive('checked', fn ($condition) => "<?php if ({$condition}) { echo 'checked'; } ?>");
        Blade::directive('selected', fn ($condition) => "<?php if ({$condition}) { echo 'selected'; } ?>");
    }
}
