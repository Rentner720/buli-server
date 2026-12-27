<?php

namespace App\Providers;

use App\Models\Setting;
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
        Gate::define('admin', fn (User $user) => $user->is_admin);
        Gate::define('see-table-prediction', fn (User $user) => $user->is_admin || !Setting::get(Setting::HIDE_TABLE_PREDICTION));
        Gate::define('see-payout-table', fn (User $user) => $user->is_admin || !Setting::get(Setting::HIDE_PAYOUT_TABLE));
    }
}
