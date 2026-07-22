<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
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
        // Cap default string length so composite indexes fit within
        // MySQL/utf8mb4 key-length limits (e.g. spatie permission tables).
        Schema::defaultStringLength(191);

        // Admins are super-users: grant every ability without an explicit
        // permission check. Returning null lets normal checks proceed.
        Gate::before(function (User $user, string $ability) {
            return $user->hasRole('Admin') ? true : null;
        });
    }
}
