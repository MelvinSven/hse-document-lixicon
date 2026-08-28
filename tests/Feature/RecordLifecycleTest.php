<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Form;
use App\Models\Record;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Reading, editing and destroying a filed record. Files are never publicly
 * linked; every read passes through an authenticated, authorised route.
 */
class RecordLifecycleTest extends TestCase
{
    use RefreshDatabase;

    private Record $record;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');

        $form = Form::factory()->create();
        $this->record = Record::factory()->create([
            'form_id' => $form->id,
            'file_path' => "records/{$form->id}/scan.pdf",
            'original_filename' => 'scan.pdf',
        ]);

        Storage::disk('local')->put($this->record->file_path, '%PDF-1.4 fake');
    }

    /** Inline, so the scan opens in a tab rather than downloading. */
    public function test_a_record_streams_inline_for_viewing(): void
    {
        $response = $this->actingAs($this->admin())->get(route('records.view', $this->record));

        $response->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringContainsString('inline', $response->headers->get('Content-Disposition'));
    }

    public function test_a_record_streams_as_an_attachment_for_download(): void
    {
        $response = $this->actingAs($this->admin())->get(route('records.download', $this->record));

        $response->assertOk();
        $this->assertStringContainsString('attachment', $response->headers->get('Content-Disposition'));
        $this->assertStringContainsString('scan.pdf', $response->headers->get('Content-Disposition'));
    }

    /** A row whose file has gone missing must 404, not stream nothing. */
    public function test_a_missing_file_is_a_404(): void
    {
        Storage::disk('local')->delete($this->record->file_path);

        $this->actingAs($this->admin())->get(route('records.view', $this->record))->assertNotFound();
        $this->actingAs($this->admin())->get(route('records.download', $this->record))->assertNotFound();
    }

    public function test_a_record_can_be_edited(): void
    {
        $this->actingAs($this->admin())
            ->put(route('records.update', $this->record), [
                'title' => 'Corrected title',
                'record_date' => '2026-02-01',
                'template_revision' => 'Rev.4',
                'proyek' => 'Proyek Menara',
            ])
            ->assertRedirect(route('forms.show', $this->record->form))
            ->assertSessionHas('status', 'Arsip dokumen diperbarui.');

        $fresh = $this->record->fresh();
        $this->assertSame('Corrected title', $fresh->title);
        $this->assertSame('2026-02-01', $fresh->record_date->toDateString());
        $this->assertSame('Rev.4', $fresh->template_revision);
        $this->assertSame('Proyek Menara', $fresh->proyek);
    }

    public function test_editing_a_record_is_logged(): void
    {
        $this->actingAs($this->admin())->put(route('records.update', $this->record), [
            'title' => 'Corrected title',
            'record_date' => '2026-02-01',
        ]);

        $this->assertDatabaseHas('activity_logs', [
            'action' => 'edit',
            'subject_type' => 'Record',
            'description' => 'Mengubah arsip dokumen "Corrected title"',
        ]);
    }

    public function test_an_edit_cannot_set_a_future_date_or_blank_title(): void
    {
        $this->actingAs($this->admin())
            ->put(route('records.update', $this->record), [
                'title' => '',
                'record_date' => now()->addWeek()->toDateString(),
            ])
            ->assertSessionHasErrors(['title', 'record_date']);
    }

    /**
     * Hard delete, file and row together, nothing retained. Decided in the
     * grilling session and recorded in SPEC.md §8 as a known audit exposure.
     */
    public function test_deleting_a_record_destroys_the_file_too(): void
    {
        $path = $this->record->file_path;

        $this->actingAs($this->admin())
            ->delete(route('records.destroy', $this->record))
            ->assertRedirect(route('forms.show', $this->record->form))
            ->assertSessionHas('status', 'Arsip dokumen dihapus permanen.');

        $this->assertDatabaseMissing('records', ['id' => $this->record->id]);
        Storage::disk('local')->assertMissing($path);
    }

    public function test_deleting_a_record_is_not_logged(): void
    {
        ActivityLog::query()->delete();

        $this->actingAs($this->admin())->delete(route('records.destroy', $this->record));

        $this->assertSame(0, ActivityLog::count());
    }

    public function test_the_edit_screen_renders(): void
    {
        $this->actingAs($this->admin())
            ->get(route('records.edit', $this->record))
            ->assertOk()
            ->assertSee($this->record->title);
    }

    public function test_the_uploads_page_carries_the_sop_and_form_pickers(): void
    {
        $sops = $this->actingAs($this->admin())
            ->get(route('records.index'))
            ->assertOk()
            ->viewData('sops');

        $entry = $sops->firstWhere('id', $this->record->form->sop_id);

        $this->assertSame(1, $entry['forms_count']);
        $this->assertSame($this->record->form->codeWithRevision(), $entry['forms'][0]['code']);
    }
}
