<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Form;
use App\Models\Sop;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\File\File;
use Throwable;

/**
 * Files one blank under an SOP, creating the form it belongs to on the way.
 * The form is read off the filename, the way the HSE folder names them:
 *
 *   F-WI-002.01.Rev.0 - Checklist APAR.docx  -> F-WI-002.01 at Rev.0, "Checklist APAR"
 *
 * One definition shared by `forms:import` and the Impor Formulir button on
 * sops/show, so a folder imported from the console and the same folder dropped
 * in the browser cannot land differently.
 *
 * A form already on the SOP at that code and revision is reused, never
 * renamed. A blank already on it under the same filename is skipped, so a
 * re-run picks up where a failed one stopped instead of reissuing every blank.
 */
class FormImport
{
    /** Same set FormTemplateController::store accepts. */
    public const EXTENSIONS = ['doc', 'docx', 'xls', 'xlsx', 'pdf'];

    /**
     * @return array{code: string, revision: string, name: string}|null
     */
    public static function parse(string $filename): ?array
    {
        $pattern = '/^(?<code>\S+?)[.\-](?<rev>Rev\.\d+)\s*-\s*(?<name>.+)\.(?<ext>[a-z]+)$/i';

        if (! preg_match($pattern, $filename, $m) || ! in_array(strtolower($m['ext']), self::EXTENSIONS, true)) {
            return null;
        }

        return ['code' => $m['code'], 'revision' => $m['rev'], 'name' => trim($m['name'])];
    }

    /**
     * @return array{status: 'filed'|'skipped', form: Form, message: string}
     */
    public function import(Sop $sop, File $file, string $filename): array
    {
        $parsed = self::parse($filename);

        if ($parsed === null) {
            throw new \InvalidArgumentException(
                "Nama berkas {$filename} tidak dikenali. Gunakan pola \"F-XXX.01.Rev.0 - Nama Formulir.docx\"."
            );
        }

        $form = $sop->forms()
            ->where('form_code', $parsed['code'])
            ->where('current_revision', $parsed['revision'])
            ->first();

        if ($form?->templates()->where('original_filename', $filename)->exists()) {
            return ['status' => 'skipped', 'form' => $form, 'message' => "Sudah ada pada {$form->codeWithRevision()}."];
        }

        $path = Storage::disk('local')->putFile('templates/pending', $file);
        $final = null;

        try {
            return DB::transaction(function () use ($sop, $form, $parsed, $file, $filename, $path, &$final) {
                if (! $form) {
                    $form = $sop->forms()->create([
                        'form_code' => $parsed['code'],
                        'form_name' => $parsed['name'],
                        'current_revision' => $parsed['revision'],
                    ]);
                    ActivityLog::record('create', $form, "Membuat formulir {$form->codeWithRevision()} — {$form->form_name}");
                }

                // Under the form's own folder, as templates.store files it.
                $final = "templates/{$form->id}/".basename($path);
                Storage::disk('local')->move($path, $final);

                $revision = $form->nextTemplateRevision();
                $template = $form->templates()->create([
                    'revision' => $revision,
                    'file_path' => $final,
                    'original_filename' => $filename,
                    'file_size' => $file->getSize(),
                    'mime_type' => $file->getMimeType() ?? 'application/octet-stream',
                    'uploaded_by' => Auth::id(),
                ]);

                ActivityLog::record(
                    'upload',
                    $template,
                    "Mengunggah formulir template {$filename} ({$revision}) untuk {$form->codeWithRevision()}"
                );

                return ['status' => 'filed', 'form' => $form, 'message' => "Diimpor sebagai {$form->codeWithRevision()}."];
            });
        } catch (Throwable $e) {
            // The rows rolled back; the copy on disk did not, and an orphaned
            // blank is invisible to every screen and every delete.
            Storage::disk('local')->delete(array_filter([$path, $final]));

            throw $e;
        }
    }
}
