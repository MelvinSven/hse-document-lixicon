<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use Illuminate\View\View;

class ActivityLogController extends Controller
{
    public function __invoke(): View
    {
        $entries = ActivityLog::with('user')
            ->latest()
            ->paginate(50);

        return view('activity', compact('entries'));
    }
}
