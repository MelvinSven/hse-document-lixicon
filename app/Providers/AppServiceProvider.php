<?php

namespace App\Providers;

use App\Models\Role;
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
            // Gallery abilities are granted per role on the Peran screen, so the
            // bypass must not answer them either, or HRD could never be denied.
            if ($ability === 'administer' || in_array($ability, Role::MEDIA_ABILITIES, true)) {
                return null;
            }

            return $user->hasFullAccess() ? true : null;
        });

        // Managing users and roles, and reading the archive-wide activity log.
        Gate::define('administer', fn (User $user) => $user->isAdmin());

        // Video and photo galleries: view/create/edit/delete per role, set on
        // the Peran screen (2026-11-04). Independent of SOP grants.
        foreach (Role::MEDIA_ABILITIES as $ability) {
            // A user with no role keeps what every account had before: viewing.
            Gate::define($ability, fn (User $user) => in_array($ability, $user->role?->mediaAccess() ?? ['video.view', 'photo.view'], true));
        }

        // Toolbox Meeting Reports: the role's own TBM checkbox, all or nothing
        // (read, write, delete, print). Full-access roles reach it through the
        // bypass above, like every other non-administer ability.
        Gate::define('tbm', fn (User $user) => (bool) $user->role?->can_tbm);
    }
}
