<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ActivityLogController extends Controller
{
    /**
     * Admin only. The log's subjects are polymorphic — SOPs, forms, records and
     * templates all land in one table — so scoping it per role would mean
     * resolving every row back to an SOP. Until that is worth building, a
     * department reading another department's document names here would be a
     * leak the rest of the application does not permit.
     */
    public function __invoke(): View
    {
        Gate::authorize('administer');

        $entries = ActivityLog::with('user')
            ->latest()
            ->paginate(50);

        return view('activity', compact('entries'));
    }
}
