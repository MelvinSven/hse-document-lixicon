<?php

namespace App\Console\Commands;

use App\Models\ActivityLog;
use App\Models\Sop;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Http\File;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

/**
 * Bulk-file the signed procedure PDFs a master-list row stands for, from a
 * folder of them, without forty trips through the upload panel on sops/show.
 *
 * It does exactly what SopDocumentController::store does per file and nothing
 * more: PDF only, copied onto the private `local` disk under the SOP's id,
 * stamped with the SOP's revision *as it stands* (a re-upload corrects the file
 * on file; a new edition of the procedure is a new `sops` row — see
 * SopDocument's docblock), and logged as an upload.
 *
 * A file is matched to its SOP by name. The stem up to the first space is the
 * SOP code, and an optional `.Rev.N` after it is the revision:
 *
 *   SOP-ABMS-01.pdf                            -> SOP-ABMS-01, revision unstated
 *   SOP-PRO-01.Rev.1.pdf                       -> SOP-PRO-01 at Rev.1
 *   SOP-HSE-01 Emergency Preparedness.pdf      -> SOP-HSE-01, revision unstated
 *
 * A stated revision must match a row exactly. An unstated one is only accepted
 * when the code names a single row: grants key on the code across every
 * revision, but a document is filed against one of them, and guessing which
 * would put the procedure under the wrong edition. Rename the file with its
 * `.Rev.N` to resolve that.
 */
class ImportSopDocuments extends Command
{
    /** The ceiling SopDocumentController carries, in bytes rather than KB. */
    private const MAX_UPLOAD_BYTES = 102400 * 1024;

    protected $signature = 'sop:import-documents
                            {dir : Folder of SOP procedure PDFs}
                            {--user= : Username of the account to record as uploader}
                            {--force : File a document even when one of the same name is already on it}
                            {--dry-run : Report what would be filed without writing anything}';

    protected $description = 'File a folder of signed SOP procedure PDFs against their master-list rows';

    public function handle(): int
    {
        $dir = rtrim((string) $this->argument('dir'), '/\\');

        if (! is_dir($dir)) {
            $this->error("Cannot read {$dir}");

            return self::FAILURE;
        }

        $uploader = $this->uploader();

        if ($uploader === false) {
            return self::FAILURE;
        }

        $files = glob($dir.'/*.[pP][dD][fF]') ?: [];
        sort($files);

        if ($files === []) {
            $this->error("No PDFs in {$dir}");

            return self::FAILURE;
        }

        [$planned, $problems] = $this->plan($files);

        $this->info(sprintf('Read %d PDFs, matched %d.', count($files), count($planned)));

        foreach ($problems as $problem) {
            $this->warn('  '.$problem);
        }

        if ($this->option('dry-run')) {
            $this->table(['File', 'SOP', 'Revision', 'Size'], array_map(fn ($p) => [
                $p['filename'],
                $p['sop']->sop_code,
                $p['sop']->current_revision,
                $this->humanSize($p['size']),
            ], $planned));
            $this->comment('Dry run — nothing written.');

            return $problems === [] ? self::SUCCESS : self::FAILURE;
        }

        if ($planned === []) {
            return self::FAILURE;
        }

        // The uploader is signed in for the run rather than passed along: the
        // row's uploaded_by and the activity log's user_id are then filled from
        // one source, the way a real upload fills them.
        if ($uploader) {
            Auth::login($uploader);
        }

        $stored = [];
        $filed = 0;

        try {
            DB::transaction(function () use ($planned, &$stored, &$filed) {
                foreach ($planned as $entry) {
                    $sop = $entry['sop'];

                    $path = Storage::disk('local')->putFile(
                        "sop-documents/{$sop->id}",
                        new File($entry['path'])
                    );

                    if ($path === false) {
                        throw new RuntimeException("Could not store {$entry['filename']}.");
                    }

                    $stored[] = $path;

                    $document = $sop->documents()->create([
                        'revision' => $sop->current_revision,
                        'file_path' => $path,
                        'original_filename' => $entry['filename'],
                        'file_size' => $entry['size'],
                        'mime_type' => 'application/pdf',
                        'uploaded_by' => Auth::id(),
                    ]);

                    ActivityLog::record(
                        'upload',
                        $document,
                        "Mengunggah dokumen SOP {$document->original_filename} untuk {$sop->codeWithRevision()}"
                    );

                    $filed++;
                    $this->line("  {$entry['filename']} -> {$sop->codeWithRevision()}");
                }
            });
        } catch (Throwable $e) {
            // The rows are gone with the rollback; the copies on disk are not,
            // and an orphaned file under sop-documents/ is invisible to every
            // screen and to the delete that would have removed it.
            Storage::disk('local')->delete($stored);
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->info("Filed {$filed} SOP documents.");

        return $problems === [] ? self::SUCCESS : self::FAILURE;
    }

    /**
     * The account the uploads are recorded against. Nothing here consults the
     * policy — SopDocumentPolicy::create is a flat false that only the
     * Gate::before bypass gets past, and a console run has no request behind it
     * — so the account is required to be one that could have filed these by
     * hand, rather than the check being skipped altogether.
     *
     * Named by username, which is what an account here has: the email column
     * was dropped when logins moved to usernames (migration
     * 2026_08_24_000002_replace_user_email_with_username).
     *
     * @return User|null|false false on a bad --user, null when none was given
     */
    private function uploader(): User|null|false
    {
        $username = $this->option('user');

        if (! $username) {
            $this->warn('No --user given; documents will be filed with no uploader recorded.');

            return null;
        }

        $user = User::where('username', $username)->first();

        if (! $user) {
            $this->error("No account with username {$username}.");

            return false;
        }

        if (! $user->hasFullAccess()) {
            $this->error("{$username} has no full access and could not file these by hand.");

            return false;
        }

        return $user;
    }

    /**
     * @param  array<int, string>  $files
     * @return array{0: array<int, array{path: string, filename: string, size: int, sop: Sop}>, 1: array<int, string>}
     */
    private function plan(array $files): array
    {
        $planned = [];
        $problems = [];

        foreach ($files as $path) {
            $filename = basename($path);

            if (! $this->isPdf($path)) {
                $problems[] = "{$filename}: not a PDF — skipped.";

                continue;
            }

            $size = filesize($path);

            if ($size > self::MAX_UPLOAD_BYTES) {
                $problems[] = "{$filename}: {$this->humanSize($size)} is over the 100 MB ceiling — skipped.";

                continue;
            }

            [$code, $revision] = $this->parse($filename);

            $matches = Sop::where('sop_code', $code)
                ->when($revision, fn ($q) => $q->where('current_revision', $revision))
                ->orderBy('current_revision')
                ->get();

            if ($matches->isEmpty()) {
                $problems[] = "{$filename}: no master-list row for {$code}"
                    .($revision ? " at {$revision}" : '').' — skipped.';

                continue;
            }

            if ($matches->count() > 1) {
                $problems[] = "{$filename}: {$code} is on the master list at "
                    .$matches->pluck('current_revision')->implode(', ')
                    .' — rename the file with its .Rev.N and run again.';

                continue;
            }

            $sop = $matches->first();

            if (! $this->option('force') && $sop->documents()->where('original_filename', $filename)->exists()) {
                $problems[] = "{$filename}: already on {$sop->codeWithRevision()} — skipped (--force to file it again).";

                continue;
            }

            $planned[] = [
                'path' => $path,
                'filename' => $filename,
                'size' => $size,
                'sop' => $sop,
            ];
        }

        return [$planned, $problems];
    }

    /**
     * Both rules the upload route carries, as far as a file on disk can answer
     * them: the extension says PDF (glob saw to that) and the bytes agree.
     */
    private function isPdf(string $path): bool
    {
        return is_readable($path)
            && filesize($path) > 0
            && (new File($path))->getMimeType() === 'application/pdf';
    }

    /**
     * @return array{0: string, 1: string|null} code, and the stated revision
     */
    private function parse(string $filename): array
    {
        $stem = preg_replace('/\.pdf$/i', '', $filename);

        preg_match('/^(?<code>[A-Za-z0-9-]+)(?:\.(?<rev>Rev\.\d+))?(?:\s.*)?$/', $stem, $match);

        return [$match['code'] ?? $stem, ($match['rev'] ?? '') !== '' ? $match['rev'] : null];
    }

    /** Mirrors SopDocument::humanFileSize — same widths, for the dry-run table. */
    private function humanSize(int $bytes): string
    {
        if ($bytes < 1024) {
            return $bytes.' B';
        }

        return $bytes < 1048576
            ? round($bytes / 1024).' KB'
            : round($bytes / 1048576, 1).' MB';
    }
}
