<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Photo;
use App\Models\PhotoAlbum;
use App\Services\PhotoDeletion;
use App\Services\PhotoThumbnail;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class PhotoController extends Controller
{
    public function store(Request $request, PhotoAlbum $photoAlbum, PhotoThumbnail $thumbnails): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'file' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'mimetypes:image/jpeg,image/png,image/webp', 'dimensions:min_width=1,min_height=1', 'max:10240'],
            'upload_key' => ['nullable', 'uuid'],
        ], [
            'file.max' => 'Ukuran foto maksimal 10 MB.',
            'file.image' => 'Pilih foto JPG, PNG, atau WebP yang valid.',
            'file.mimes' => 'Foto harus berupa JPG, PNG, atau WebP.',
            'file.mimetypes' => 'Foto harus berupa JPG, PNG, atau WebP.',
            'file.dimensions' => 'Foto tidak dapat dibaca. Pilih JPG, PNG, atau WebP yang valid.',
        ]);

        $key = $validated['upload_key'] ?? (string) Str::uuid();
        $path = null;
        $thumbnail = null;

        try {
            $photo = DB::transaction(function () use ($request, $photoAlbum, $key, $thumbnails, &$path, &$thumbnail) {
                $album = PhotoAlbum::whereKey($photoAlbum->id)->lockForUpdate()->firstOrFail();
                if ($existing = $album->photos()->where('upload_key', $key)->first()) {
                    return $existing;
                }

                $file = $request->file('file');
                $path = $file->store("photos/{$album->id}", 'local');
                abort_unless($path, 500, 'Foto gagal disimpan. Silakan coba lagi.');
                $thumbnail = $thumbnails->create($file, $path);
                $photo = $album->photos()->create([
                    'upload_key' => $key, 'original_name' => $file->getClientOriginalName(),
                    'file_path' => $path, 'thumbnail_path' => $thumbnail,
                    'file_size' => $file->getSize(), 'mime_type' => $file->getMimeType(),
                    'uploaded_by' => $request->user()->id,
                ]);
                ActivityLog::record('upload', $photo, "Mengunggah foto \"{$photo->original_name}\" ke album \"{$album->title}\"");

                return $photo;
            });
        } catch (Throwable $error) {
            Storage::disk('local')->delete(array_filter([$path, $thumbnail]));
            throw $error;
        }

        return $request->expectsJson()
            ? response()->json(['id' => $photo->id, 'message' => 'Foto diunggah.'], $path ? 201 : 200)
            : redirect()->route('photo-albums.show', $photoAlbum)->with('status', 'Foto diunggah.');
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
            'Cache-Control' => 'private, no-store',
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
        $albumId = $photo->photo_album_id;
        if (! $deletion->delete($photo)) {
            return redirect()->route('photo-albums.show', $albumId)
                ->withErrors('Foto gagal dihapus. Silakan coba lagi.');
        }

        return redirect()->route('photo-albums.show', $albumId)->with('status', 'Foto dihapus.');
    }
}
