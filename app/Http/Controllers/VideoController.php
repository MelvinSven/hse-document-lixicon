<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Video;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * The video gallery.
 *
 * Reading it is open to every signed-in account; filing one is Admin's alone.
 * That split is enforced on the routes with can:administer, not with a policy,
 * and deliberately so: Gate::before hands every ability to a full-access role,
 * so a VideoPolicy::create returning isAdmin() would still let HRD upload. The
 * 'administer' gate is the one ability that bypass excludes — see
 * AppServiceProvider — which makes it the only way to say "Admin, and nobody
 * else" in this application.
 */
class VideoController extends Controller
{
    /** Cards per page. Three rows of the widest grid. */
    private const PER_PAGE = 12;

    /**
     * The gallery itself, newest first.
     *
     * Not scoped to a role: a video is company-wide, unlike an SOP, and
     * nothing here hangs off the grant matrix. Every account that may sign in
     * may watch.
     */
    public function index(): View
    {
        $videos = Video::with('uploader')
            ->orderByDesc('video_date')
            // Two videos filed under one date still have an order, and it is
            // the order they were filed in.
            ->orderByDesc('id')
            ->paginate(self::PER_PAGE);

        return view('videos.index', compact('videos'));
    }

    public function create(): View
    {
        return view('videos.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $video = Video::create($this->validated($request) + ['uploaded_by' => Auth::id()]);

        ActivityLog::record('upload', $video, "Menambahkan video \"{$video->title}\"");

        return redirect()->route('videos.index')->with('status', 'Video ditambahkan.');
    }

    public function edit(Video $video): View
    {
        return view('videos.edit', compact('video'));
    }

    /**
     * Corrects a catalogue entry, the link included: a wrong video pasted under
     * the right title is the whole reason this screen exists, so the link is
     * editable and reparsed rather than frozen at whatever was filed first.
     *
     * uploaded_by is deliberately not touched. It says who filed the entry, not
     * who last corrected it — the activity log is where the correction is
     * recorded, and overwriting the filer would lose the only record of who
     * brought the video into the archive.
     */
    public function update(Request $request, Video $video): RedirectResponse
    {
        $video->update($this->validated($request));

        ActivityLog::record('edit', $video, "Mengubah video \"{$video->title}\"");

        return redirect()->route('videos.index')->with('status', 'Video diperbarui.');
    }

    /**
     * One set of rules behind both the add and the edit screen, as one Blade
     * partial draws both forms. Two copies would be two answers to what a valid
     * video is.
     *
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        $validated = $request->validate([
            'youtube_url' => ['required', 'string', 'max:2048', $this->youtubeLink()],
            'title' => ['required', 'string', 'max:255'],
            // The one optional field on the form.
            'description' => ['nullable', 'string', 'max:5000'],
            // No future date, as records are filed: the gallery holds what has
            // been made, not what is planned.
            'video_date' => ['required', 'date', 'before_or_equal:today'],
            'proyek' => ['required', 'string', 'max:255'],
        ]);

        return [
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'video_date' => $validated['video_date'],
            'proyek' => $validated['proyek'],
            'youtube_url' => $validated['youtube_url'],
            // Parsed here rather than trusted from the client: the preview on
            // the form does the same sum, but only for the person filling it in.
            'youtube_id' => Video::youtubeId($validated['youtube_url']),
        ];
    }

    /**
     * Removes the catalogue entry. Nothing is deleted on YouTube — this
     * archive never held the file, only the link to it.
     */
    public function destroy(Video $video): RedirectResponse
    {
        $video->delete();

        return redirect()->route('videos.index')->with('status', 'Video dihapus.');
    }

    /**
     * A link YouTube would recognise. Every form of it is accepted; what is
     * refused is a link to somewhere else, or a YouTube URL with no video in
     * it. Video::youtubeId is the single definition — see its docblock.
     */
    private function youtubeLink(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) {
            if (Video::youtubeId((string) $value) === null) {
                $fail('Tautan YouTube tidak dikenali. Tempel tautan video YouTube, misalnya https://www.youtube.com/watch?v=xxxxxxxxxxx.');
            }
        };
    }
}
