<?php

namespace App\Console\Commands;

use App\Models\ActivityLog;
use App\Models\Form;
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
                $sop = Sop::firstWhere('sop_code', $entry['code']);

                if ($sop) {
                    $sop->update(['sop_name' => $entry['name']]);
                    $tally['sop_updated']++;
                } else {
                    $sop = Sop::create(['sop_code' => $entry['code'], 'sop_name' => $entry['name']]);
                    $tally['sop_created']++;
                    ActivityLog::record('create', $sop, "Imported SOP {$sop->sop_code} - {$sop->sop_name}");
                }

                foreach ($entry['forms'] as $form) {
                    $existing = Form::firstWhere('form_code', $form['code']);

                    if ($existing) {
                        $existing->update([
                            'form_name' => $form['name'],
                            'current_revision' => $form['revision'],
                        ]);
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
                $catalogue[$sopCode] = ['code' => $sopCode, 'name' => $sopName, 'forms' => []];
                $current = $sopCode;
            }

            if ($formCode === '' || $formCode === '-') {
                continue;
            }

            if ($current === null) {
                $problems[] = "Line {$number}: form {$formCode} has no SOP above it — skipped.";

                continue;
            }

            // The same form code listed under two SOPs is a cross-reference, not
            // two documents. File it under the SOP its own code points at.
            if (isset($seenForms[$formCode])) {
                $winner = $this->bestOwner($formCode, [$seenForms[$formCode], $current]);
                $loser = $winner === $seenForms[$formCode] ? $current : $seenForms[$formCode];

                $problems[] = "Form {$formCode} is listed under both {$seenForms[$formCode]} and {$current} "
                    ."— filed under {$winner}, not duplicated under {$loser}.";

                if ($winner !== $seenForms[$formCode]) {
                    $catalogue[$seenForms[$formCode]]['forms'] = array_values(array_filter(
                        $catalogue[$seenForms[$formCode]]['forms'],
                        fn ($f) => $f['code'] !== $formCode
                    ));
                    $seenForms[$formCode] = $current;
                    $catalogue[$current]['forms'][] = $this->form($formCode, $formName);
                }

                continue;
            }

            $seenForms[$formCode] = $current;
            $catalogue[$current]['forms'][] = $this->form($formCode, $formName);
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
     * Form codes carry their revision as a suffix (F-PRC-01.01.Rev.1). Lift it
     * into current_revision so uploads default correctly, but leave the code
     * itself exactly as the document controller wrote it.
     */
    private function form(string $code, string $name): array
    {
        preg_match('/[.\-](Rev\.\d+)$/i', $code, $match);

        return [
            'code' => $code,
            'name' => $name,
            'revision' => $match[1] ?? 'Rev.0',
        ];
    }

    private function truncate(string $value, int $length = 52): string
    {
        return strlen($value) > $length ? substr($value, 0, $length - 1).'…' : $value;
    }
}
