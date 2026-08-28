<?php

namespace Tests\Feature;

use App\Models\Form;
use App\Models\FormTemplate;
use App\Models\Record;
use App\Models\Sop;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FormCrudTest extends TestCase
{
    use RefreshDatabase;

    private Sop $sop;

    protected function setUp(): void
    {
        parent::setUp();
        $this->sop = Sop::factory()->create();
    }

    public function test_a_form_can_be_created_under_an_sop(): void
    {
        $this->actingAs($this->admin())
            ->post(route('forms.store', $this->sop), [
                'form_code' => 'F-NEW-01.01',
                'form_name' => 'Attendance Form',
                'current_revision' => 'Rev.0',
            ])
            ->assertRedirect()
            ->assertSessionHas('status', 'Formulir dibuat.');

        $this->assertDatabaseHas('forms', [
            'sop_id' => $this->sop->id,
            'form_code' => 'F-NEW-01.01',
            'form_name' => 'Attendance Form',
        ]);
    }

    public function test_creating_a_form_is_logged(): void
    {
        $this->actingAs($this->admin())->post(route('forms.store', $this->sop), [
            'form_code' => 'F-LOG-01.01',
            'form_name' => 'Logged Form',
            'current_revision' => 'Rev.0',
        ]);

        $this->assertDatabaseHas('activity_logs', [
            'action' => 'create',
            'subject_type' => 'Form',
            'description' => 'Membuat formulir F-LOG-01.01/Rev.0 — Logged Form',
        ]);
    }

    public function test_every_field_is_required(): void
    {
        $this->actingAs($this->admin())
            ->post(route('forms.store', $this->sop), [])
            ->assertSessionHasErrors(['form_code', 'form_name', 'current_revision']);
    }

    /** A form code names a form within its SOP, not across the archive. */
    public function test_the_same_code_may_live_under_a_different_sop(): void
    {
        Form::factory()->create(['sop_id' => $this->sop->id, 'form_code' => 'F-SHARED-01.01']);
        $other = Sop::factory()->create();

        $this->actingAs($this->admin())
            ->post(route('forms.store', $other), [
                'form_code' => 'F-SHARED-01.01',
                'form_name' => 'Same Code, Other SOP',
                'current_revision' => 'Rev.0',
            ])
            ->assertRedirect();

        $this->assertSame(2, Form::where('form_code', 'F-SHARED-01.01')->count());
    }

    public function test_a_form_page_lists_its_records(): void
    {
        $form = Form::factory()->create(['sop_id' => $this->sop->id]);
        Record::factory()->create(['form_id' => $form->id, 'title' => 'Signed sheet March']);

        $this->actingAs($this->admin())
            ->get(route('forms.show', $form))
            ->assertOk()
            ->assertSee('Signed sheet March');
    }

    /** Proyek moved here from the Uploads page and has to survive the move. */
    public function test_a_form_page_shows_the_project_a_record_belongs_to(): void
    {
        $form = Form::factory()->create(['sop_id' => $this->sop->id]);
        Record::factory()->create(['form_id' => $form->id, 'proyek' => 'Jetty Extension']);

        $this->actingAs($this->admin())
            ->get(route('forms.show', $form))
            ->assertOk()
            ->assertSee('Proyek')
            ->assertSee('Jetty Extension');
    }

    public function test_a_form_page_can_filter_its_records_by_title(): void
    {
        $form = Form::factory()->create(['sop_id' => $this->sop->id]);
        Record::factory()->create(['form_id' => $form->id, 'title' => 'March intake']);
        Record::factory()->create(['form_id' => $form->id, 'title' => 'April intake']);

        $this->actingAs($this->admin())
            ->get(route('forms.show', ['form' => $form, 'q' => 'March']))
            ->assertOk()
            ->assertSee('March intake')
            ->assertDontSee('April intake');
    }

    /**
     * The Proyek filter (2026-08-28). Free text on the upload panel, so the
     * options offered are whatever the form already holds — see
     * FormController::show.
     */
    public function test_a_form_page_can_filter_its_records_by_project(): void
    {
        $form = Form::factory()->create(['sop_id' => $this->sop->id]);
        Record::factory()->create(['form_id' => $form->id, 'title' => 'Jetty sheet', 'proyek' => 'Jetty Extension']);
        Record::factory()->create(['form_id' => $form->id, 'title' => 'Depot sheet', 'proyek' => 'Depot Rebuild']);

        $this->actingAs($this->admin())
            ->get(route('forms.show', ['form' => $form, 'proyek' => 'Jetty Extension']))
            ->assertOk()
            ->assertSee('Jetty sheet')
            ->assertDontSee('Depot sheet');
    }

    /** A term and a project narrow together rather than replacing each other. */
    public function test_a_title_and_a_project_narrow_together(): void
    {
        $form = Form::factory()->create(['sop_id' => $this->sop->id]);
        Record::factory()->create(['form_id' => $form->id, 'title' => 'March intake', 'proyek' => 'Jetty Extension']);
        Record::factory()->create(['form_id' => $form->id, 'title' => 'April intake', 'proyek' => 'Jetty Extension']);
        Record::factory()->create(['form_id' => $form->id, 'title' => 'March intake', 'proyek' => 'Depot Rebuild']);

        $this->actingAs($this->admin())
            ->get(route('forms.show', ['form' => $form, 'q' => 'March', 'proyek' => 'Jetty Extension']))
            ->assertOk()
            ->assertSee('Jetty Extension')
            ->assertDontSee('April intake');
    }

    /** Only the projects this form holds are offered; another form's are not. */
    public function test_the_project_filter_offers_only_this_forms_projects(): void
    {
        $form = Form::factory()->create(['sop_id' => $this->sop->id]);
        $other = Form::factory()->create(['sop_id' => $this->sop->id]);
        Record::factory()->create(['form_id' => $form->id, 'proyek' => 'Jetty Extension']);
        Record::factory()->create(['form_id' => $other->id, 'proyek' => 'Depot Rebuild']);

        $this->actingAs($this->admin())
            ->get(route('forms.show', $form))
            ->assertOk()
            ->assertSee('Semua Proyek')
            ->assertSee('Jetty Extension')
            ->assertDontSee('Depot Rebuild');
    }

    /**
     * A project no row here carries is dropped rather than applied. A stale
     * bookmark should show the whole list, not an empty table filtered on
     * something that was never on offer.
     */
    public function test_an_unknown_project_does_not_empty_the_list(): void
    {
        $form = Form::factory()->create(['sop_id' => $this->sop->id]);
        Record::factory()->create(['form_id' => $form->id, 'title' => 'Jetty sheet', 'proyek' => 'Jetty Extension']);

        $this->actingAs($this->admin())
            ->get(route('forms.show', ['form' => $form, 'proyek' => 'Nothing Like This']))
            ->assertOk()
            ->assertSee('Jetty sheet');
    }

    /** A form with no projects on file offers no filter at all. */
    public function test_a_form_without_projects_offers_no_filter(): void
    {
        $form = Form::factory()->create(['sop_id' => $this->sop->id]);
        Record::factory()->create(['form_id' => $form->id, 'proyek' => null]);

        $this->actingAs($this->admin())
            ->get(route('forms.show', $form))
            ->assertOk()
            ->assertDontSee('Semua Proyek');
    }

    /**
     * Every filed scan carries its own Lihat control (2026-08-28). The title
     * above it already links to records.view; the Aksi column is where people
     * look for a named control.
     */
    public function test_each_record_row_offers_a_view_action(): void
    {
        $form = Form::factory()->create(['sop_id' => $this->sop->id]);
        $record = Record::factory()->create(['form_id' => $form->id]);

        $this->actingAs($this->admin())
            ->get(route('forms.show', $form))
            ->assertOk()
            ->assertSee(route('records.view', $record), false)
            ->assertSee('Lihat');
    }

    public function test_a_form_can_be_edited(): void
    {
        $form = Form::factory()->create(['sop_id' => $this->sop->id, 'form_name' => 'Old']);

        $this->actingAs($this->admin())
            ->put(route('forms.update', $form), [
                'form_code' => $form->form_code,
                'form_name' => 'New',
                'current_revision' => 'Rev.3',
            ])
            ->assertRedirect()
            ->assertSessionHas('status', 'Formulir diperbarui.');

        $this->assertSame('New', $form->fresh()->form_name);
        $this->assertSame('Rev.3', $form->fresh()->current_revision);
    }

    public function test_an_empty_form_can_be_deleted(): void
    {
        $form = Form::factory()->create(['sop_id' => $this->sop->id]);

        $this->actingAs($this->admin())
            ->delete(route('forms.destroy', $form))
            ->assertRedirect(route('sops.show', $this->sop))
            ->assertSessionHas('status', 'Formulir dihapus.');

        $this->assertDatabaseMissing('forms', ['id' => $form->id]);
    }

    public function test_a_form_holding_records_cannot_be_deleted(): void
    {
        $form = Form::factory()->create(['sop_id' => $this->sop->id]);
        Record::factory()->create(['form_id' => $form->id]);

        $this->actingAs($this->admin())
            ->delete(route('forms.destroy', $form))
            ->assertSessionHasErrors('form');

        $this->assertDatabaseHas('forms', ['id' => $form->id]);
    }

    /**
     * The template rows cascade with the form; the files on disk do not, and an
     * orphaned .docx nobody can reach is just litter.
     */
    public function test_deleting_a_form_takes_its_blank_templates_off_disk(): void
    {
        Storage::fake('local');
        $form = Form::factory()->create(['sop_id' => $this->sop->id]);

        $paths = [];
        foreach (['one.docx', 'two.docx'] as $name) {
            $path = "templates/{$form->id}/{$name}";
            Storage::disk('local')->put($path, 'blank');
            FormTemplate::factory()->create(['form_id' => $form->id, 'file_path' => $path]);
            $paths[] = $path;
        }

        $this->actingAs($this->admin())->delete(route('forms.destroy', $form))->assertRedirect();

        foreach ($paths as $path) {
            Storage::disk('local')->assertMissing($path);
        }

        $this->assertDatabaseMissing('form_templates', ['form_id' => $form->id]);
    }

    /**
     * Scanned records are filed from the Uploads page, which asks which form
     * they belong to. The form's own page shows what has been filed, and offers
     * no way to add more.
     */
    public function test_the_form_page_carries_no_upload_panel(): void
    {
        $form = Form::factory()->create(['sop_id' => $this->sop->id]);

        $this->actingAs($this->admin())
            ->get(route('forms.show', $form))
            ->assertOk()
            ->assertDontSee('uploader(', false)
            ->assertDontSee('Unggah formulir terisi')
            ->assertDontSee(route('records.store', $form), false)
            ->assertSee(route('records.index'), false);
    }

    /** The panel it was removed from still lives on the Uploads page. */
    public function test_the_uploads_page_still_carries_the_panel(): void
    {
        $this->actingAs($this->admin())
            ->get(route('records.index'))
            ->assertOk()
            ->assertSee('uploader(', false)
            ->assertSee('Unggah formulir terisi');
    }

    public function test_the_form_page_hands_its_own_id_to_the_upload_screen(): void
    {
        $form = Form::factory()->create(['sop_id' => $this->sop->id]);

        $this->actingAs($this->admin())
            ->get(route('forms.show', $form))
            ->assertOk()
            ->assertSee('Unggah Dokumen')
            ->assertSee(route('records.index', ['form' => $form->id]), false);
    }

    /** Both ids, so the pickers open filled in rather than asking again. */
    public function test_the_upload_screen_preselects_the_form_it_was_sent(): void
    {
        $form = Form::factory()->create(['sop_id' => $this->sop->id]);

        $preselect = $this->actingAs($this->admin())
            ->get(route('records.index', ['form' => $form->id]))
            ->assertOk()
            ->viewData('preselect');

        $this->assertSame(['sop' => $this->sop->id, 'form' => $form->id], $preselect);
    }

    public function test_the_upload_screen_preselects_nothing_on_its_own(): void
    {
        $this->assertNull(
            $this->actingAs($this->admin())->get(route('records.index'))->assertOk()->viewData('preselect')
        );

        $this->assertNull(
            $this->actingAs($this->admin())->get(route('records.index', ['form' => 9999]))->assertOk()->viewData('preselect')
        );
    }

    /** And nothing else: the filed scans are listed on their own form. */
    public function test_the_uploads_page_lists_no_records(): void
    {
        $form = Form::factory()->create(['sop_id' => $this->sop->id]);
        Record::factory()->create(['form_id' => $form->id, 'title' => 'Signed sheet March']);

        $this->actingAs($this->admin())
            ->get(route('records.index'))
            ->assertOk()
            ->assertDontSee('Signed sheet March')
            ->assertDontSee('Arsip dokumen terarsip');
    }

    public function test_the_create_and_edit_screens_render(): void
    {
        $form = Form::factory()->create(['sop_id' => $this->sop->id]);

        $this->actingAs($this->admin())->get(route('forms.create', $this->sop))->assertOk();
        $this->actingAs($this->admin())->get(route('forms.edit', $form))->assertOk()->assertSee($form->form_code);
    }
}
