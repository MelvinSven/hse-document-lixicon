<?php

namespace App\Console\Commands;

use App\Models\ActivityLog;
use App\Models\Sop;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ImportCatalogue extends Command
{
    protected $signature = 'catalogue:import
                            {file : Tab-separated file of SOPs and forms}
                            {--dry-run : Parse and report without writing anything}';

    protected $description = 'Import the SOP and form catalogue from a tab-separated file';

    /**
     * Expected columns, tab separated:
     *
     *   index | sop_code | sop_name | form_code | form_name
     *
     * A row carrying an SOP code opens a new SOP. Rows with the first three
     * columns blank attach further forms to whichever SOP is currently open.
     * A literal "-" in the form columns means the SOP has no forms.
     */
    public function handle(): int
    {
        $path = $this->argument('file');

        if (! is_readable($path)) {
            $this->error("Cannot read {$path}");

            return self::FAILURE;
        }

        [$catalogue, $problems] = $this->parse($path);

        $formCount = array_sum(array_map(fn ($s) => count($s['forms']), $catalogue));
        $this->info(sprintf('Parsed %d SOPs and %d forms.', count($catalogue), $formCount));

        foreach ($problems as $problem) {
            $this->warn('  '.$problem);
        }

        if ($this->option('dry-run')) {
            $this->table(['SOP Code', 'SOP Name', 'Forms'], array_map(
                fn ($s) => [$s['code'], $this->truncate($s['name']), count($s['forms'])],
                $catalogue
            ));
            $this->comment('Dry run — nothing written.');

            return self::SUCCESS;
        }

        $tally = ['sop_created' => 0, 'sop_updated' => 0, 'form_created' => 0, 'form_updated' => 0];

        DB::transaction(function () use ($catalogue, &$tally) {
            foreach ($catalogue as $entry) {
                $sop = Sop::where('sop_code', $entry['code'])
                    ->where('current_revision', $entry['revision'])
                    ->first();

                if ($sop) {
                    $sop->update(['sop_name' => $entry['name']]);
                    $tally['sop_updated']++;
                } else {
                    $sop = Sop::create([
                        'sop_code' => $entry['code'],
                        'sop_name' => $entry['name'],
                        'current_revision' => $entry['revision'],
                    ]);
                    $tally['sop_created']++;
                    ActivityLog::record('create', $sop, "Imported SOP {$sop->codeWithRevision()} - {$sop->sop_name}");
                }

                foreach ($entry['forms'] as $form) {
                    // Matched on code *and* revision, as the SOP lookup above
                    // is. A form code can name two revisions under one SOP now,
                    // and matching on the code alone would pick whichever row
                    // came first and overwrite its revision with the other's.
                    $existing = $sop->forms()
                        ->where('form_code', $form['code'])
                        ->where('current_revision', $form['revision'])
                        ->first();

                    if ($existing) {
                        $existing->update(['form_name' => $form['name']]);
                        $tally['form_updated']++;

                        continue;
                    }

                    $created = $sop->forms()->create([
                        'form_code' => $form['code'],
                        'form_name' => $form['name'],
                        'current_revision' => $form['revision'],
                    ]);
                    $tally['form_created']++;
                    ActivityLog::record('create', $created, "Imported form {$created->form_code} - {$created->form_name}");
                }
            }
        });

        $this->info(sprintf(
            'SOPs: %d created, %d updated. Forms: %d created, %d updated.',
            $tally['sop_created'], $tally['sop_updated'], $tally['form_created'], $tally['form_updated']
        ));

        return self::SUCCESS;
    }

    /**
     * @return array{0: array<int, array{code: string, name: string, forms: array}>, 1: array<int, string>}
     */
    private function parse(string $path): array
    {
        $catalogue = [];
        $problems = [];
        $seenForms = [];
        $seenRevisions = [];
        $current = null;

        foreach (file($path, FILE_IGNORE_NEW_LINES) as $number => $raw) {
            $cells = array_map(fn ($c) => trim(str_replace("\r", '', $c)), explode("\t", $raw));

            if (count(array_filter($cells, fn ($c) => $c !== '')) === 0) {
                continue;
            }

            $sopCode = $cells[1] ?? '';
            $sopName = $cells[2] ?? '';
            $formCode = $cells[3] ?? '';
            $formName = $cells[4] ?? '';

            if ($sopCode !== '') {
                $sop = $this->sop($sopCode, $sopName);
                $catalogue[$sop['code']] = $sop;
                $current = $sop['code'];
            }

            if ($formCode === '' || $formCode === '-') {
                continue;
            }

            if ($current === null) {
                $problems[] = "Line {$number}: form {$formCode} has no SOP above it — skipped.";

                continue;
            }

            // Keyed on the stored code, not the raw cell: the same form at two
            // revisions is still one document.
            $parsed = $this->form($formCode, $formName);

            // The same code at the same revision under the same SOP is one
            // document listed twice. A *different* revision is a reissue, and
            // both blanks belong in the master list.
            $revisionKey = $current.'|'.$parsed['code'].'|'.$parsed['revision'];

            if (isset($seenRevisions[$revisionKey])) {
                $problems[] = "Form {$formCode} is listed twice under {$current} at {$parsed['revision']} — filed once.";

                continue;
            }

            // The same form code listed under two SOPs is a cross-reference, not
            // two documents. File it under the SOP its own code points at.
            if (isset($seenForms[$parsed['code']]) && $seenForms[$parsed['code']] !== $current) {
                $owner = $seenForms[$parsed['code']];
                $winner = $this->bestOwner($parsed['code'], [$owner, $current]);
                $loser = $winner === $owner ? $current : $owner;

                $problems[] = "Form {$formCode} is listed under both {$owner} and {$current} "
                    ."— filed under {$winner}, not duplicated under {$loser}.";

                if ($winner !== $owner) {
                    $catalogue[$owner]['forms'] = array_values(array_filter(
                        $catalogue[$owner]['forms'],
                        fn ($f) => $f['code'] !== $parsed['code']
                    ));
                    $seenForms[$parsed['code']] = $current;
                    $seenRevisions[$revisionKey] = true;
                    $catalogue[$current]['forms'][] = $parsed;
                }

                continue;
            }

            $seenForms[$parsed['code']] = $current;
            $seenRevisions[$revisionKey] = true;
            $catalogue[$current]['forms'][] = $parsed;
        }

        return [array_values($catalogue), $problems];
    }

    /**
     * Which SOP does this form code actually belong to? The one whose own code,
     * stripped of its prefix, opens the form's code: F-HSE-01.02 belongs to
     * SOP-HSE-01, never to SOP-ABMS-03.
     */
    private function bestOwner(string $formCode, array $candidates): string
    {
        $formStem = preg_replace('/^F-/', '', $formCode);

        foreach ($candidates as $sopCode) {
            $sopStem = preg_replace(['/^SOP-/', '#/Rev\.\d+$#'], '', $sopCode);

            if ($sopStem !== '' && str_starts_with($formStem, $sopStem)) {
                return $sopCode;
            }
        }

        return $candidates[0];
    }

    /**
     * SOP codes carry their revision after a slash (SOP-HRD-01/Rev.1). Split it
     * out, so a revision bump edits one field instead of renaming the SOP.
     */
    private function sop(string $code, string $name): array
    {
        preg_match('#^(.*)/(Rev\.\d+)$#i', $code, $match);

        return [
            'code' => $match[1] ?? $code,
            'name' => $name,
            'revision' => $match[2] ?? 'Rev.0',
            'forms' => [],
        ];
    }

    /**
     * Form codes carry their revision as a suffix (F-PRC-01.01.Rev.1). Split it
     * out the same way, so uploads default to the right revision and the code
     * stays stable across revisions.
     */
    private function form(string $code, string $name): array
    {
        preg_match('/^(.*)[.\-](Rev\.\d+)$/i', $code, $match);

        return [
            'code' => $match[1] ?? $code,
            'name' => $name,
            'revision' => $match[2] ?? 'Rev.0',
        ];
    }

    private function truncate(string $value, int $length = 52): string
    {
        return strlen($value) > $length ? substr($value, 0, $length - 1).'…' : $value;
    }
}
