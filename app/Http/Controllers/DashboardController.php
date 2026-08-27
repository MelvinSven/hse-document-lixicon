<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Form;
use App\Models\Record;
use App\Models\Sop;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /** Rows under "Unggahan terbaru". Five, at the user's request (2026-08-27). */
    private const RECENT_RECORDS = 5;

    /** Rows under "Aktivitas terbaru", before the link out to /activity. Same. */
    private const RECENT_ACTIVITY = 5;

    /**
     * The summary screen. Every figure on it is drawn through the same
     * visibleTo() scopes the listings use, so a department's dashboard counts
     * its own shelf and nobody else's — a count is a disclosure like any other,
     * and an archive-wide total would tell Purchasing how much HSE has filed.
     *
     * The activity panel is the one exception, and it hangs on 'administer'
     * rather than on full access: the log's subjects are polymorphic and cannot
     * be scoped per role (see ActivityLogController), so HRD reaches every
     * document without reaching this. Same gate, one screen over.
     */
    public function __invoke(): View
    {
        $this->authorize('viewAny', Sop::class);

        $user = Auth::user();

        return view('dashboard', [
            // Rows, not codes: two revisions of one SOP are two controlled
            // documents, and the master list counts them the same way.
            'sopCount' => Sop::visibleTo($user)->count(),
            'formCount' => Form::visibleTo($user)->count(),
            'recordCount' => Record::visibleTo($user)->count(),
            // Filed this month, not dated this month. record_date is when the
            // paper was signed and can be backdated by years; created_at is the
            // throughput figure a document controller is looking for here.
            'recordsThisMonth' => Record::visibleTo($user)
                ->where('created_at', '>=', now()->startOfMonth())
                ->count(),
            'storageUsed' => Record::formatBytes(
                (int) Record::visibleTo($user)->sum('file_size')
            ),
            'recentRecords' => Record::visibleTo($user)
                ->with(['form.sop', 'uploader'])
                ->latest()
                ->take(self::RECENT_RECORDS)
                ->get(),
            'activity' => $this->activity(),
        ]);
    }

    /**
     * The newest log entries, or null for everyone who may not read the log.
     * Null rather than an empty collection: the view has to tell "nothing has
     * happened yet" apart from "this panel is not yours", and only the first
     * gets an empty state.
     *
     * @return Collection<int, ActivityLog>|null
     */
    private function activity(): ?Collection
    {
        if (! Gate::allows('administer')) {
            return null;
        }

        return ActivityLog::with('user')
            ->latest()
            ->take(self::RECENT_ACTIVITY)
            ->get();
    }
}
