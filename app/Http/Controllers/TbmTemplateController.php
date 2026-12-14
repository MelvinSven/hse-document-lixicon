<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Tbm;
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
 * TBM templates, per project (2026-12-11). Behind can:tbm with the reports.
 * The project is always the signed-in account's own, never one the client
 * names, so an officer only ever reads and writes their own site's set.
 *
 * Since 2026-12-14 a template keeps the logo and photos too, as its own
 * copies. store() copies what is already on the server — the report being
 * edited (tbm_id) and the template the form was started from (template_id,
 * template_photos) — then the form posts each photo picked but not yet
 * uploaded to storePhoto(), one per request, as it does for a report.
 */
class TbmTemplateController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $projectId = $request->user()->project_id;
        abort_unless($projectId, 422, 'Akun Anda belum ditugaskan ke proyek, jadi template tidak dapat disimpan.');

        $data = TbmController::validatedReport($request, template: true);
        $request->validate([
            'tbm_id' => ['nullable', 'integer'],
            'template_id' => ['nullable', 'integer'],
            'template_photos' => ['nullable', 'array'],
            'template_photos.*.index' => ['required', 'integer', 'min:0'],
            'template_photos.*.kategori' => ['required', 'string', 'max:255'],
        ], [], ['template_photos.*.kategori' => 'kategori foto']);
        $tbm = $request->filled('tbm_id') ? Tbm::with('photos')->findOrFail($request->integer('tbm_id')) : null;
        $source = $request->filled('template_id') ? TbmTemplate::ownedBy($request->user(), $request->integer('template_id')) : null;
        $name = trim($request->string('template_name'));

        $copied = [];
        $old = [];
        try {
            $template = DB::transaction(function () use ($request, $projectId, $name, $data, $tbm, $source, &$copied, &$old) {
                $template = TbmTemplate::firstOrNew(['project_id' => $projectId, 'name' => $name]);
                $old = $template->exists ? $template->filePaths() : [];
                $template->fill(['data' => $data, 'created_by' => $request->user()->id])->save();
                $dir = 'tbm-templates/'.$template->id;
                $copy = function (?string $from) use ($dir, &$copied) {
                    return $copied[] = TbmTemplate::copyFile($from, $dir);
                };

                // A new file, else the box, else the logo the form was showing.
                $file = $request->file('partner_logo');
                $logoFrom = $request->boolean('remove_partner_logo') ? null : ($tbm?->partner_logo_path ? $tbm : $source);
                if ($file) {
                    $copied[] = $logo = $file->store($dir, 'local');
                    abort_unless($logo, 500, 'Logo gagal disimpan. Silakan coba lagi.');
                    $mime = $file->getMimeType();
                } else {
                    $logo = $copy($logoFrom?->partner_logo_path);
                    $mime = $logo ? $logoFrom->partner_logo_mime : null;
                }

                $photo = fn (array $from, string $kategori) => [
                    'kategori' => $kategori,
                    'file_path' => $copy($from['file_path']) ?? abort(404, 'Foto "'.$from['original_name'].'" tidak ditemukan.'),
                    'thumbnail_path' => $copy($from['thumbnail_path']),
                    'original_name' => $from['original_name'], 'mime_type' => $from['mime_type'], 'file_size' => $from['file_size'],
                ];
                $photos = [
                    ...($tbm?->photos ?? collect())->map(fn ($from) => $photo($from->toArray(), $from->kategori)),
                    ...collect($request->input('template_photos', []))->map(fn (array $item) => $photo(
                        $source?->photo((int) $item['index']) ?? abort(404), $item['kategori'],
                    )),
                ];

                $template->update(['partner_logo_path' => $logo, 'partner_logo_mime' => $mime, 'photos' => $photos]);
                ActivityLog::record($template->wasRecentlyCreated ? 'upload' : 'edit', $template, "Menyimpan template TBM \"{$template->name}\"");

                return $template;
            });
        } catch (Throwable $error) {
            Storage::disk('local')->delete(array_filter($copied));
            throw $error;
        }
        // Only once the row points at the new copies, and the source may be this very template.
        Storage::disk('local')->delete($old);

        return response()->json([
            'message' => "Template \"{$template->name}\" disimpan.",
            'photos_url' => route('tbm.templates.photos.store', $template),
        ], $template->wasRecentlyCreated ? 201 : 200);
    }

    public function storePhoto(Request $request, TbmTemplate $template, PhotoThumbnail $thumbnails): JsonResponse
    {
        $this->own($request, $template);
        $data = $request->validate(TbmPhotoController::RULES, TbmPhotoController::MESSAGES);

        $file = $request->file('file');
        $path = $file->store('tbm-templates/'.$template->id, 'local');
        abort_unless($path, 500, 'Foto gagal disimpan. Silakan coba lagi.');
        $thumbnail = null;
        try {
            $thumbnail = $thumbnails->create($file, $path);
            DB::transaction(function () use ($template, $data, $file, $path, $thumbnail) {
                $template = TbmTemplate::lockForUpdate()->findOrFail($template->id);
                $template->update(['photos' => [...($template->photos ?? []), [
                    'kategori' => $data['kategori'], 'file_path' => $path, 'thumbnail_path' => $thumbnail,
                    'original_name' => $file->getClientOriginalName(), 'mime_type' => $file->getMimeType(), 'file_size' => $file->getSize(),
                ]]]);
            });
        } catch (Throwable $error) {
            Storage::disk('local')->delete(array_filter([$path, $thumbnail]));
            throw $error;
        }

        return response()->json(['message' => 'Foto diunggah.'], 201);
    }

    public function logo(Request $request, TbmTemplate $template): StreamedResponse
    {
        $this->own($request, $template);

        return $this->stream($template->partner_logo_path, $template->partner_logo_mime);
    }

    /** The preview where there is one, as TbmPhotoController::thumbnail does. */
    public function photo(Request $request, TbmTemplate $template, int $index): StreamedResponse
    {
        $this->own($request, $template);
        $photo = $template->photo($index);
        $thumbnail = $photo['thumbnail_path'] && Storage::disk('local')->exists($photo['thumbnail_path']);

        return $thumbnail
            ? $this->stream($photo['thumbnail_path'], 'image/jpeg')
            : $this->stream($photo['file_path'], $photo['mime_type']);
    }

    public function destroy(Request $request, TbmTemplate $template): RedirectResponse
    {
        $this->own($request, $template);
        if (! $template->deleteWithFiles()) {
            return redirect()->route('tbm.create')->withErrors('Template gagal dihapus. Silakan coba lagi.');
        }

        return redirect()->route('tbm.create')->with('status', 'Template dihapus.');
    }

    private function own(Request $request, TbmTemplate $template): void
    {
        abort_unless($template->project_id === $request->user()->project_id, 404);
    }

    private function stream(?string $path, ?string $mime): StreamedResponse
    {
        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, 'gambar', [
            'Content-Type' => $mime,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
