<?php

namespace App\Http\Controllers;

use App\Models\Record;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SearchController extends Controller
{
    /**
     * Metadata search only. Scanned PDFs carry no text layer, so nothing here
     * reaches inside the files — see SPEC.md §4.
     */
    public function __invoke(Request $request): View
    {
        $term = trim($request->string('q')->toString());

        $results = collect();

        if ($term !== '') {
            $results = Record::query()
                ->with(['form.sop', 'uploader'])
                ->whereHas('form', fn ($q) => $q->where('form_code', 'like', "%{$term}%")
                    ->orWhere('form_name', 'like', "%{$term}%")
                    ->orWhereHas('sop', fn ($s) => $s->where('sop_code', 'like', "%{$term}%")
                        ->orWhere('sop_name', 'like', "%{$term}%")))
                ->orWhere('title', 'like', "%{$term}%")
                ->orWhere('template_revision', 'like', "%{$term}%")
                ->orWhere('record_date', 'like', "%{$term}%")
                ->orderByDesc('record_date')
                ->paginate(25)
                ->withQueryString();
        }

        return view('search', ['results' => $results, 'term' => $term]);
    }
}
