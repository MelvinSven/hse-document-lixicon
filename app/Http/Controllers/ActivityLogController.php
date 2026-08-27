<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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
    public function index(Request $request): View
    {
        Gate::authorize('administer');

        // One day, picked from a calendar (2026-08-27). Validated rather than
        // trusted: a date input only ever posts Y-m-d, so anything else came
        // from a hand-edited URL, and silently matching nothing would read as
        // "nothing happened that day".
        $request->validate([
            'tanggal' => ['nullable', 'date_format:Y-m-d'],
        ], [
            'tanggal.date_format' => 'Tanggal tidak dikenali.',
        ]);

        $date = trim($request->string('tanggal')->toString());

        $entries = ActivityLog::with('user')
            // whereDate, not a range: created_at is a timestamp and an equality
            // on it would only ever match the stroke of midnight.
            ->when($date !== '', fn ($query) => $query->whereDate('created_at', $date))
            ->latest()
            ->paginate(50)
            // The pager has to keep the day it is paging through.
            ->appends(array_filter(['tanggal' => $date]));

        return view('activity', compact('entries', 'date'));
    }

    /**
     * Remove one entry, at the user's request (2026-08-26).
     *
     * The same 'administer' gate as reading it, and no wider: this is the audit
     * trail, and the ability to prune it is the ability to erase the evidence of
     * what was uploaded or changed. Recorded as an exposure in SPEC.md §8
     * alongside the record deletions it can now hide.
     *
     * Deliberately not logged. Every other deletion in the system is silent
     * (§8), and an entry saying an entry was removed would be the one row a
     * pruning admin deletes next.
     */
    public function destroy(ActivityLog $log): RedirectResponse
    {
        Gate::authorize('administer');

        $log->delete();

        // back(), not a redirect to the first page: the log paginates at 50 and
        // deleting from page three should leave you on page three.
        return back()->with('status', 'Entri aktivitas dihapus.');
    }

    /**
     * Remove the ticked entries in one go (2026-08-26). Same gate, same silence
     * as destroy() — this is that action with a longer list.
     *
     * Ids are validated as integers and nothing more. There is no ownership to
     * check on a log row and no scoping to apply: 'administer' already means
     * the whole log, so an id that names a row this user may not touch does not
     * exist. Ids that match nothing simply delete nothing.
     */
    public function destroyMany(Request $request): RedirectResponse
    {
        Gate::authorize('administer');

        $data = $request->validate([
            'ids' => ['required', 'array'],
            'ids.*' => ['integer'],
        ], [
            'ids.required' => 'Pilih setidaknya satu entri untuk dihapus.',
        ]);

        $deleted = ActivityLog::whereIn('id', $data['ids'])->delete();

        // The count comes from the delete, not from the posted list: a stale
        // page can tick a row somebody else has already removed, and reporting
        // what was asked for rather than what happened would overstate it.
        return back()->with('status', $deleted.' entri aktivitas dihapus.');
    }
}
