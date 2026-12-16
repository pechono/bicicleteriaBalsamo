<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Blade;
use App\Http\Middleware\IsAdmin;
use Livewire\Livewire;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Livewire vuelve a exigir el rol en cada acción, no solo al abrir la página.
        Livewire::addPersistentMiddleware([IsAdmin::class]);

        Blade::component('components.menu-info', 'menuInfo');
        Blade::if('admin', function () {
            return auth()->check() && auth()->user()->user_type === 'Admin';
        });
    }
}
