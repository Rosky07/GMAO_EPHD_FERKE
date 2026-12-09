<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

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
        Gate::define('manage-users', fn (User $user): bool => $user->role === 'admin');
        Gate::define('manage-referentials', fn (User $user): bool => $user->role === 'admin');
        // Les techniciens créent et modifient ; seule l'administration supprime des données métier.
        Gate::define('delete-records', fn (User $user): bool => $user->role === 'admin');
    }
}
