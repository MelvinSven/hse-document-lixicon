<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\PhotoAlbum;
use App\Services\PhotoDeletion;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PhotoAlbumController extends Controller
{
    public function index(Request $request): View
    {
        $term = trim($request->string('q')->toString());
        $proyek = trim($request->string('proyek')->toString());
        $pattern = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $term).'%';
        $albums = PhotoAlbum::with('coverPhoto')->withCount('photos')
            ->when($term !== '', fn (Builder $query) => $query->whereRaw("title LIKE ? ESCAPE '!'", [$pattern]))
            ->when($proyek !== '', fn (Builder $query) => $query->where('proyek', $proyek))
            ->orderByDesc('activity_date')->orderByDesc('id')->paginate(12)
            ->appends(array_filter(['q' => $term, 'proyek' => $proyek], fn (string $value) => $value !== ''));

        return view('photo-albums.index', [
            'albums' => $albums, 'term' => $term, 'proyek' => $proyek,
            'asked' => $term !== '' || $proyek !== '',
            'total' => PhotoAlbum::count(), 'projects' => $this->projects(),
        ]);
    }

    public function create(): View
    {
        return view('photo-albums.create', ['projects' => $this->projects()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $album = DB::transaction(function () use ($request) {
            $album = PhotoAlbum::create($this->validated($request) + ['uploaded_by' => $request->user()->id]);
            ActivityLog::record('upload', $album, "Menambahkan album foto \"{$album->title}\"");

            return $album;
        });

        return redirect()->route('photo-albums.show', $album)->with('status', 'Album dibuat. Silakan unggah foto.');
    }

    public function show(PhotoAlbum $photoAlbum): View
    {
        $photoAlbum->load(['photos', 'uploader']);

        return view('photo-albums.show', ['album' => $photoAlbum]);
    }

    public function edit(PhotoAlbum $photoAlbum): View
    {
        return view('photo-albums.edit', ['album' => $photoAlbum, 'projects' => $this->projects()]);
    }

    public function update(Request $request, PhotoAlbum $photoAlbum): RedirectResponse
    {
        DB::transaction(function () use ($request, $photoAlbum) {
            $photoAlbum->update($this->validated($request));
            ActivityLog::record('edit', $photoAlbum, "Mengubah album foto \"{$photoAlbum->title}\"");
        });

        return redirect()->route('photo-albums.show', $photoAlbum)->with('status', 'Album diperbarui.');
    }

    public function destroy(PhotoAlbum $photoAlbum, PhotoDeletion $deletion): RedirectResponse
    {
        // Each successful photo deletion commits before the next file is
        // attempted. A later disk failure must not restore now-broken rows.
        foreach ($photoAlbum->photos as $photo) {
            if (! $deletion->delete($photo)) {
                return redirect()->route('photo-albums.show', $photoAlbum)
                    ->withErrors('Album belum dihapus. Sebagian foto gagal dihapus; foto yang sudah dihapus tidak dikembalikan. Silakan coba lagi.');
            }
        }

        $deleted = DB::transaction(function () use ($photoAlbum) {
            $album = PhotoAlbum::whereKey($photoAlbum->id)->lockForUpdate()->firstOrFail();
            // A concurrent upload between deletions is retained, not cascaded
            // away without deleting its private file.
            if ($album->photos()->exists()) {
                return false;
            }
            $album->delete();

            return true;
        });

        if (! $deleted) {
            return redirect()->route('photo-albums.show', $photoAlbum)
                ->withErrors('Ada foto baru di album ini. Periksa album, lalu coba hapus lagi.');
        }

        return redirect()->route('photo-albums.index')->with('status', 'Album dan seluruh fotonya dihapus.');
    }

    private function projects()
    {
        return PhotoAlbum::whereNotNull('proyek')->where('proyek', '!=', '')
            ->distinct()->orderBy('proyek')->pluck('proyek');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'activity_date' => ['required', 'date', 'before_or_equal:today'],
            'proyek' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
        ]);
    }
}
