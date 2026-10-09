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
        // Universal document access, per PRs/user-roles.md. This must return
        // null — not false — for everyone else: a false here is a verdict, and
        // would deny every gate in the application before any policy runs.
        //
        // 'administer' is excluded deliberately. Full access is about documents;
        // letting the bypass answer it would hand every full-access role the
        // account manager and the activity log, which is the exact split this
        // was built to draw (2026-08-24).
        Gate::before(function (User $user, string $ability) {
            if ($ability === 'administer') {
                return null;
            }

            return $user->hasFullAccess() ? true : null;
        });

        // Managing users and roles, and reading the archive-wide activity log.
        Gate::define('administer', fn (User $user) => $user->isAdmin());

        // Company-wide photo albums: Admin and HRD manage every album, while
        // every signed-in account reads. This follows the full-access shape,
        // independently of SOP grants; video writes remain Admin only.
        Gate::define('manage-photo-albums', fn (User $user) => $user->hasFullAccess());
    }
}
