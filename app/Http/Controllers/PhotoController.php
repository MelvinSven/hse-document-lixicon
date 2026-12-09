<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Photo;
use App\Services\PhotoDeletion;
use App\Services\PhotoThumbnail;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class PhotoController extends Controller
{
    public function index(Request $request): View
    {
        $term = trim($request->string('q')->toString());
        $proyek = trim($request->string('proyek')->toString());
        $pattern = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $term).'%';
        $photos = Photo::query()
            ->when($term !== '', fn (Builder $query) => $query->whereRaw("title LIKE ? ESCAPE '!'", [$pattern]))
            ->when($proyek !== '', fn (Builder $query) => $query->where('proyek', $proyek))
            ->orderByDesc('activity_date')->orderByDesc('id')->paginate(12)
            ->appends(array_filter(['q' => $term, 'proyek' => $proyek], fn (string $value) => $value !== ''));

        return view('photos.index', [
            'photos' => $photos, 'term' => $term, 'proyek' => $proyek,
            'asked' => $term !== '' || $proyek !== '',
            'total' => Photo::count(), 'projects' => $this->projects(),
        ]);
    }

    public function create(): View
    {
        return view('photos.create', ['projects' => $this->projects()]);
    }

    public function edit(Photo $photo): View
    {
        return view('photos.edit', ['photo' => $photo, 'projects' => $this->projects()]);
    }

    public function update(Request $request, Photo $photo): RedirectResponse
    {
        $metadata = $request->validate($this->metadataRules());
        DB::transaction(function () use ($metadata, $photo) {
            $photo->update($metadata);
            ActivityLog::record('edit', $photo, "Mengubah foto \"{$photo->title}\"");
        });

        return redirect()->route('photos.index')->with('status', 'Foto diperbarui.');
    }

    public function store(Request $request, PhotoThumbnail $thumbnails): JsonResponse|RedirectResponse
    {
        $metadata = $request->validate($this->metadataRules() + [
            'file' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'mimetypes:image/jpeg,image/png,image/webp', 'dimensions:min_width=1,min_height=1', 'max:10240'],
        ], [
            'file.max' => 'Ukuran foto maksimal 10 MB.',
            'file.image' => 'Pilih foto JPG, PNG, atau WebP yang valid.',
            'file.mimes' => 'Foto harus berupa JPG, PNG, atau WebP.',
            'file.mimetypes' => 'Foto harus berupa JPG, PNG, atau WebP.',
            'file.dimensions' => 'Foto tidak dapat dibaca. Pilih JPG, PNG, atau WebP yang valid.',
        ]);

        $path = null;
        $thumbnail = null;

        try {
            $photo = DB::transaction(function () use ($request, $metadata, $thumbnails, &$path, &$thumbnail) {
                $file = $request->file('file');
                $path = $file->store('photos/individual', 'local');
                abort_unless($path, 500, 'Foto gagal disimpan. Silakan coba lagi.');
                $thumbnail = $thumbnails->create($file, $path);
                $photo = Photo::create(collect($metadata)->except('file')->all() + [
                    'upload_key' => (string) Str::uuid(), 'original_name' => $file->getClientOriginalName(),
                    'file_path' => $path, 'thumbnail_path' => $thumbnail,
                    'file_size' => $file->getSize(), 'mime_type' => $file->getMimeType(),
                    'uploaded_by' => $request->user()->id,
                ]);
                ActivityLog::record('upload', $photo, "Mengunggah foto \"{$photo->title}\"");

                return $photo;
            });
        } catch (Throwable $error) {
            Storage::disk('local')->delete(array_filter([$path, $thumbnail]));
            throw $error;
        }

        return $request->expectsJson()
            ? response()->json(['id' => $photo->id, 'message' => 'Foto diunggah.'], 201)
            : redirect()->route('photos.index')->with('status', 'Foto diunggah.');
    }

    private function metadataRules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'activity_date' => ['required', 'date', 'before_or_equal:today'],
            'proyek' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
        ];
    }

    private function projects()
    {
        return Photo::whereNotNull('proyek')->where('proyek', '!=', '')
            ->distinct()->orderBy('proyek')->pluck('proyek');
    }

    public function view(Photo $photo): StreamedResponse
    {
        return $this->image($photo, false);
    }

    public function thumbnail(Photo $photo): StreamedResponse
    {
        return $this->image($photo, true);
    }

    private function image(Photo $photo, bool $thumbnail): StreamedResponse
    {
        $disk = Storage::disk('local');
        $useThumbnail = $thumbnail && $photo->thumbnail_path && $disk->exists($photo->thumbnail_path);
        $path = $useThumbnail ? $photo->thumbnail_path : $photo->file_path;
        abort_unless($disk->exists($path), 404);

        return $disk->response($path, $useThumbnail ? 'pratinjau.jpg' : $photo->original_name, [
            'Content-Type' => $useThumbnail ? 'image/jpeg' : $photo->mime_type,
            'X-Content-Type-Options' => 'nosniff',
            // A photo's file never changes after upload, so the grid's previews may sit in the
            // browser's own cache for a day; the full-size original stays no-store.
            'Cache-Control' => $thumbnail ? 'private, max-age=86400' : 'private, no-store',
        ]);
    }

    public function download(Photo $photo): StreamedResponse
    {
        abort_unless(Storage::disk('local')->exists($photo->file_path), 404);

        return Storage::disk('local')->download($photo->file_path, $photo->original_name, [
            'Content-Type' => $photo->mime_type,
            'X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-store',
        ]);
    }

    public function destroy(Photo $photo, PhotoDeletion $deletion): RedirectResponse
    {
        if (! $deletion->delete($photo)) {
            return redirect()->route('photos.index')
                ->withErrors('Foto gagal dihapus. Silakan coba lagi.');
        }

        return redirect()->route('photos.index')->with('status', 'Foto dihapus.');
    }
}
