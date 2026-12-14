<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Tbm;
use App\Models\TbmPhoto;
use App\Models\TbmTemplate;
use App\Services\PhotoThumbnail;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

/**
 * A TBM's documentation photos: one file per request, private disk only.
 * A photo may instead name one of a project template's photos
 * (template_id + template_photo), which is copied in (2026-12-14).
 */
class TbmPhotoController extends Controller
{
    /** Shared with TbmTemplateController::storePhoto. */
    public const RULES = [
        'kategori' => ['required', 'string', 'max:255'],
        'file' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png', 'mimetypes:image/jpeg,image/png', 'max:51200'],
    ];

    public const MESSAGES = [
        'file.max' => 'Ukuran foto maksimal 50 MB.',
        'file.uploaded' => 'Foto gagal diunggah. Ukurannya mungkin melebihi batas server.',
        'file.image' => 'Foto harus berupa JPG atau PNG.',
        'file.mimes' => 'Foto harus berupa JPG atau PNG.',
        'file.mimetypes' => 'Foto harus berupa JPG atau PNG.',
    ];

    public function store(Request $request, Tbm $tbm, PhotoThumbnail $thumbnails): JsonResponse|RedirectResponse
    {
        $fromTemplate = $request->filled('template_id');
        $data = $request->validate($fromTemplate
            ? ['kategori' => self::RULES['kategori'], 'template_id' => ['integer'], 'template_photo' => ['required', 'integer', 'min:0']]
            : self::RULES, self::MESSAGES);

        $path = null;
        $thumbnail = null;
        try {
            $photo = DB::transaction(function () use ($request, $tbm, $data, $fromTemplate, $thumbnails, &$path, &$thumbnail) {
                $dir = 'tbm/'.$tbm->id;
                if ($fromTemplate) {
                    $from = TbmTemplate::ownedBy($request->user(), $data['template_id'])->photo($data['template_photo']);
                    $path = TbmTemplate::copyFile($from['file_path'], $dir) ?? abort(404, 'Foto template tidak ditemukan.');
                    $thumbnail = TbmTemplate::copyFile($from['thumbnail_path'], $dir);
                    $file = ['original_name' => $from['original_name'], 'file_size' => $from['file_size'], 'mime_type' => $from['mime_type']];
                } else {
                    $upload = $request->file('file');
                    $path = $upload->store($dir, 'local');
                    abort_unless($path, 500, 'Foto gagal disimpan. Silakan coba lagi.');
                    $thumbnail = $thumbnails->create($upload, $path);
                    $file = ['original_name' => $upload->getClientOriginalName(), 'file_size' => $upload->getSize(), 'mime_type' => $upload->getMimeType()];
                }
                $photo = $tbm->photos()->create($file + [
                    'kategori' => $data['kategori'], 'file_path' => $path, 'thumbnail_path' => $thumbnail,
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
