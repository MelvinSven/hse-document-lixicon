<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Form;
use App\Models\Record;
use App\Models\Sop;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Upload and edit events only. Deletions are not logged — SPEC.md §8, where that
 * exposure is recorded as a deliberate decision.
 */
class ActivityLogTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_log_is_empty_to_begin_with(): void
    {
        $this->actingAs($this->admin())
            ->get(route('activity'))
            ->assertOk()
            ->assertSee('Belum ada aktivitas yang tercatat.');
    }

    public function test_entries_name_the_user_who_caused_them(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('sops.store'), [
            'sop_code' => 'SOP-LOG-01',
            'current_revision' => 'Rev.0',
            'sop_name' => 'Logged Procedure',
        ]);

        $this->actingAs($admin)
            ->get(route('activity'))
            ->assertOk()
            ->assertSee('Membuat SOP SOP-LOG-01/Rev.0 — Logged Procedure')
            ->assertSee($admin->name);
    }

    public function test_the_newest_entry_comes_first(): void
    {
        $admin = $this->admin();

        foreach (['First', 'Second'] as $index => $name) {
            $this->actingAs($admin)->post(route('sops.store'), [
                'sop_code' => 'SOP-ORD-0'.($index + 1),
                'current_revision' => 'Rev.0',
                'sop_name' => $name,
            ]);
        }

        $this->actingAs($admin)
            ->get(route('activity'))
            ->assertOk()
            ->assertSeeInOrder(['Second', 'First']);
    }

    public function test_the_four_subject_types_all_reach_the_log(): void
    {
        Storage::fake('local');
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('sops.store'), [
            'sop_code' => 'SOP-LOG-01',
            'current_revision' => 'Rev.0',
            'sop_name' => 'Logged Procedure',
        ]);

        $sop = Sop::whereSopCode('SOP-LOG-01')->firstOrFail();

        $this->actingAs($admin)->post(route('forms.store', $sop), [
            'form_code' => 'F-LOG-01.01',
            'form_name' => 'Logged Form',
            'current_revision' => 'Rev.0',
        ]);

        $form = Form::whereFormCode('F-LOG-01.01')->firstOrFail();

        $this->actingAs($admin)->post(route('templates.store', $form), [
            'template' => UploadedFile::fake()->create('blank.docx', 40),
        ]);

        $this->actingAs($admin)->post(route('records.store', $form), [
            'file' => UploadedFile::fake()->create('scan.pdf', 40, 'application/pdf'),
            'title' => 'A scan',
            'record_date' => '2026-01-15',
        ], ['Accept' => 'application/json']);

        $this->assertEqualsCanonicalizing(
            ['Sop', 'Form', 'FormTemplate', 'Record'],
            ActivityLog::distinct()->pluck('subject_type')->all()
        );
    }

    public function test_edits_are_recorded_as_well_as_uploads(): void
    {
        $admin = $this->admin();
        $sop = Sop::factory()->create(['sop_name' => 'Before']);

        $this->actingAs($admin)->put(route('sops.update', $sop), [
            'sop_code' => $sop->sop_code,
            'current_revision' => $sop->current_revision,
            'sop_name' => 'After',
        ]);

        $this->assertDatabaseHas('activity_logs', ['action' => 'edit', 'subject_type' => 'Sop']);
    }

    /** Every deletion path in the system, confirmed silent in one place. */
    public function test_no_deletion_of_any_kind_is_logged(): void
    {
        Storage::fake('local');
        $admin = $this->admin();

        $record = Record::factory()->create();
        Storage::disk('local')->put($record->file_path, 'x');
        $form = $record->form;
        $sop = $form->sop;

        ActivityLog::query()->delete();

        $this->actingAs($admin)->delete(route('records.destroy', $record));
        $this->actingAs($admin)->delete(route('forms.destroy', $form));
        $this->actingAs($admin)->delete(route('sops.destroy', $sop));

        $this->assertSame(0, ActivityLog::count());
        $this->assertDatabaseCount('sops', 0);
    }

    public function test_the_log_paginates(): void
    {
        $admin = $this->admin();

        for ($i = 0; $i < 55; $i++) {
            ActivityLog::create([
                'user_id' => $admin->id,
                'action' => 'edit',
                'subject_type' => 'Sop',
                'subject_id' => 1,
                'description' => "Entry number {$i}",
            ]);
        }

        $response = $this->actingAs($admin)->get(route('activity'))->assertOk();

        $response->assertSee('Entry number 54');
        $this->assertCount(50, $response->viewData('entries'));
        $this->assertSame(55, $response->viewData('entries')->total());
    }
}
