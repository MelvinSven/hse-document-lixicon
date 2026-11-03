<?php

namespace App\Console\Commands;

use App\Models\ActivityLog;
use App\Models\Sop;
use App\Models\User;
use App\Services\FormImport;
use Illuminate\Console\Command;
use Illuminate\Http\File;
use Illuminate\Support\Facades\Auth;
use Throwable;

/**
 * Bulk-file a folder of blanks under one SOP, creating each form from its
 * filename (see FormImport). The console twin of the Impor Formulir button on
 * sops/show, for a folder too large to drag or a host nobody wants to click on.
 *
 *   php artisan forms:import WI-HSE-002/Rev.0 form-templates --user=admin
 *
 * The SOP is named as code/revision, as it reads on the master list. If the
 * code is on file at a single revision, the revision may be left off. --name
 * creates the SOP when it is not on the master list yet.
 */
class ImportForms extends Command
{
    protected $signature = 'forms:import
                            {sop : SOP code, optionally /Rev.N (e.g. WI-HSE-002/Rev.0)}
                            {dir : Folder of blank templates named "F-XXX.01.Rev.0 - Nama.docx"}
                            {--user= : Username of the full-access account to record as uploader}
                            {--name= : Create the SOP with this name if it is not on the master list}
                            {--dry-run : Report what would be imported without writing anything}';

    protected $description = 'Create forms under an SOP from a folder of blank templates, and file each blank';

    public function handle(FormImport $importer): int
    {
        $dir = rtrim((string) $this->argument('dir'), '/\\');

        if (! is_dir($dir)) {
            $this->error("Cannot read {$dir}");

            return self::FAILURE;
        }

        // Same rule as the button: only a role that may issue a blank imports
        // one, and a console run has no request for the policy to check.
        $user = User::where('username', (string) $this->option('user'))->first();

        if (! $user?->hasFullAccess()) {
            $this->error('--user must name an existing account with full access.');

            return self::FAILURE;
        }

        Auth::login($user);

        [$code, $revision] = array_pad(explode('/', (string) $this->argument('sop'), 2), 2, null);
        $sops = Sop::where('sop_code', $code)->when($revision, fn ($q) => $q->where('current_revision', $revision))->get();

        if ($sops->count() > 1) {
            $this->error("{$code} is on file at ".$sops->pluck('current_revision')->implode(', ').' — name one as CODE/Rev.N.');

            return self::FAILURE;
        }

        $sop = $sops->first();

        if (! $sop && ! $this->option('name')) {
            $this->error("No SOP {$code} on the master list. Pass --name=\"...\" to create it.");

            return self::FAILURE;
        }

        $files = array_values(array_filter(glob($dir.'/*') ?: [], 'is_file'));
        sort($files);

        $rows = [];
        $failed = 0;

        foreach ($files as $path) {
            $filename = basename($path);
            $parsed = FormImport::parse($filename);

            if (! $parsed) {
                $rows[] = [$filename, '—', 'skipped: name or type not recognised'];
                $failed++;

                continue;
            }

            if ($this->option('dry-run')) {
                $rows[] = [$filename, "{$parsed['code']}/{$parsed['revision']} — {$parsed['name']}", 'would import'];

                continue;
            }

            if (! $sop) {
                $sop = Sop::create(['sop_code' => $code, 'current_revision' => $revision ?? 'Rev.0', 'sop_name' => $this->option('name')]);
                ActivityLog::record('create', $sop, "Membuat SOP {$sop->codeWithRevision()} — {$sop->sop_name}");
                $this->info("Created SOP {$sop->codeWithRevision()}.");
            }

            try {
                $result = $importer->import($sop, new File($path), $filename);
                $rows[] = [$filename, $result['form']->codeWithRevision(), $result['status']];
            } catch (Throwable $e) {
                $rows[] = [$filename, '—', 'failed: '.$e->getMessage()];
                $failed++;
            }
        }

        $this->table(['File', 'Form', 'Result'], $rows);

        if ($this->option('dry-run')) {
            $this->comment('Dry run — nothing written.');
        }

        return $failed === 0 ? self::SUCCESS : self::FAILURE;
    }
}
