<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Tbm;
use App\Models\TbmPhoto;
use App\Services\PhotoThumbnail;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

/** A TBM's documentation photos: one file per request, private disk only. */
class TbmPhotoController extends Controller
{
    public function store(Request $request, Tbm $tbm, PhotoThumbnail $thumbnails): JsonResponse|RedirectResponse
    {
        $data = $request->validate([
            'kategori' => ['required', 'string', 'max:255'],
            'file' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png', 'mimetypes:image/jpeg,image/png', 'max:51200'],
        ], [
            'file.max' => 'Ukuran foto maksimal 50 MB.',
            'file.uploaded' => 'Foto gagal diunggah. Ukurannya mungkin melebihi batas server.',
            'file.image' => 'Foto harus berupa JPG atau PNG.',
            'file.mimes' => 'Foto harus berupa JPG atau PNG.',
            'file.mimetypes' => 'Foto harus berupa JPG atau PNG.',
        ]);

        $path = null;
        $thumbnail = null;
        try {
            $photo = DB::transaction(function () use ($request, $tbm, $data, $thumbnails, &$path, &$thumbnail) {
                $file = $request->file('file');
                $path = $file->store('tbm/'.$tbm->id, 'local');
                abort_unless($path, 500, 'Foto gagal disimpan. Silakan coba lagi.');
                $thumbnail = $thumbnails->create($file, $path);
                $photo = $tbm->photos()->create([
                    'kategori' => $data['kategori'], 'original_name' => $file->getClientOriginalName(),
                    'file_path' => $path, 'thumbnail_path' => $thumbnail,
                    'file_size' => $file->getSize(), 'mime_type' => $file->getMimeType(),
                    'uploaded_by' => $request->user()->id,
                ]);
                ActivityLog::record('upload', $photo, "Mengunggah foto \"{$photo->kategori}\" pada TBM \"{$tbm->nomor_tbm}\"");

                return $photo;
            });
        } catch (Throwable $error) {
            Storage::disk('local')->delete(array_filter([$path, $thumbnail]));
            throw $error;
        }

        if ($request->expectsJson()) {
            // The report's "disimpan" flash must outlive these posts to reach the show page.
            $request->session()->reflash();
        }

        return $request->expectsJson()
            ? response()->json(['id' => $photo->id, 'message' => 'Foto diunggah.'], 201)
            : redirect()->route('tbm.edit', $tbm)->with('status', 'Foto diunggah.');
    }

    public function update(Request $request, TbmPhoto $photo): RedirectResponse
    {
        $data = $request->validate(['kategori' => ['required', 'string', 'max:255']]);
        $photo->update($data);
        ActivityLog::record('edit', $photo, "Mengubah kategori foto TBM \"{$photo->tbm->nomor_tbm}\" menjadi \"{$photo->kategori}\"");

        return redirect()->route('tbm.edit', $photo->tbm_id)->with('status', 'Kategori foto diperbarui.');
    }

    public function destroy(TbmPhoto $photo): RedirectResponse
    {
        if (! $photo->deleteWithFiles()) {
            return redirect()->route('tbm.edit', $photo->tbm_id)->withErrors('Foto gagal dihapus. Silakan coba lagi.');
        }

        return redirect()->route('tbm.edit', $photo->tbm_id)->with('status', 'Foto dihapus.');
    }

    public function view(TbmPhoto $photo): StreamedResponse
    {
        return $this->image($photo, false);
    }

    public function thumbnail(TbmPhoto $photo): StreamedResponse
    {
        return $this->image($photo, true);
    }

    public function download(TbmPhoto $photo): StreamedResponse
    {
        abort_unless(Storage::disk('local')->exists($photo->file_path), 404);

        return Storage::disk('local')->download($photo->file_path, $photo->original_name, [
            'Content-Type' => $photo->mime_type,
            'X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-store',
        ]);
    }

    /** A missing preview falls back to the original, as in the gallery. */
    private function image(TbmPhoto $photo, bool $thumbnail): StreamedResponse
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
}
