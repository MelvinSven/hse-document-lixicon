<?php

namespace App\Http\Controllers;

use App\Models\Record;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class SearchController extends Controller
{
    /**
     * Metadata search only. Scanned PDFs carry no text layer, so nothing here
     * reaches inside the files — see SPEC.md §4.
     *
     * No longer linked from anywhere: the header search bar came out on
     * 2026-08-26 and the master list's own finder took the job over, categories
     * included. The route is kept because it answers the same question this
     * does, from a bookmark or a pasted URL, and Record::matching() is the one
     * definition both screens run.
     */
    public function __invoke(Request $request): View
    {
        $term = trim($request->string('q')->toString());

        $results = collect();

        if ($term !== '') {
            $results = Record::query()
                ->visibleTo(Auth::user())
                ->with(['form.sop', 'uploader'])
                ->matching($term)
                ->orderByDesc('record_date')
                ->paginate(25)
                ->withQueryString();
        }

        return view('search', ['results' => $results, 'term' => $term]);
    }
}
