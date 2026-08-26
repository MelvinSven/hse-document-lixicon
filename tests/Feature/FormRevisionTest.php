<?php

namespace Tests\Feature;

use App\Models\Form;
use App\Models\Role;
use App\Models\Sop;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * One SOP may hold the same form at two revisions. The older blank stays in the
 * master list while it is still in force, and the records filed against it keep
 * pointing at the row they were completed on.
 */
class FormRevisionTest extends TestCase
{
    use RefreshDatabase;

    private Sop $sop;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->sop = Sop::create([
            'sop_code' => 'SOP-HRD-03',
            'current_revision' => 'Rev.1',
            'sop_name' => 'Training',
        ]);

        $role = Role::updateOrCreate(['slug' => 'admin'], ['name' => 'Admin', 'is_admin' => true, 'has_full_access' => true]);
        $this->admin = User::factory()->create(['role_id' => $role->id]);
    }

    private function addForm(string $code, string $revision, string $name = 'Attendance Form')
    {
        return $this->actingAs($this->admin)->post(route('forms.store', $this->sop), [
            'form_code' => $code,
            'form_name' => $name,
            'current_revision' => $revision,
        ]);
    }

    public function test_the_same_form_code_can_be_added_at_a_second_revision(): void
    {
        $this->addForm('F-HRD-03.02', 'Rev.0')->assertRedirect();
        $this->addForm('F-HRD-03.02', 'Rev.1')->assertRedirect();

        $this->assertSame(2, Form::where('form_code', 'F-HRD-03.02')->count());
    }

    public function test_the_same_code_at_the_same_revision_is_still_rejected(): void
    {
        $this->addForm('F-HRD-03.02', 'Rev.0')->assertRedirect();
        $this->addForm('F-HRD-03.02', 'Rev.0')->assertSessionHasErrors('form_code');

        $this->assertSame(1, Form::where('form_code', 'F-HRD-03.02')->count());
    }

    public function test_a_form_cannot_be_edited_onto_a_sibling_revision(): void
    {
        $this->addForm('F-HRD-03.02', 'Rev.0');
        $this->addForm('F-HRD-03.02', 'Rev.1');

        $older = Form::where('form_code', 'F-HRD-03.02')->where('current_revision', 'Rev.0')->firstOrFail();

        $this->actingAs($this->admin)
            ->put(route('forms.update', $older), [
                'form_code' => 'F-HRD-03.02',
                'form_name' => 'Attendance Form',
                'current_revision' => 'Rev.1',
            ])
            ->assertSessionHasErrors('form_code');

        $this->assertSame('Rev.0', $older->fresh()->current_revision);
    }

    /** Editing a form without touching its code must not trip its own index. */
    public function test_a_form_can_still_be_edited_in_place(): void
    {
        $this->addForm('F-HRD-03.02', 'Rev.0');
        $form = Form::where('form_code', 'F-HRD-03.02')->firstOrFail();

        $this->actingAs($this->admin)
            ->put(route('forms.update', $form), [
                'form_code' => 'F-HRD-03.02',
                'form_name' => 'Attendance Sheet',
                'current_revision' => 'Rev.0',
            ])
            ->assertRedirect();

        $this->assertSame('Attendance Sheet', $form->fresh()->form_name);
    }

    public function test_both_revisions_are_listed_on_the_sop_page(): void
    {
        $this->addForm('F-HRD-03.02', 'Rev.0');
        $this->addForm('F-HRD-03.02', 'Rev.1');

        $this->actingAs($this->admin)
            ->get(route('sops.show', $this->sop))
            ->assertOk()
            ->assertSeeInOrder(['F-HRD-03.02', 'Rev.0', 'F-HRD-03.02', 'Rev.1']);
    }

    /**
     * The picker fills its input with the label after a choice, so two rows
     * sharing a code must not share a label — otherwise the uploader cannot
     * tell which blank the scan was completed on. Asserted against the payload
     * rather than the rendered HTML, which @js escapes twice over.
     */
    public function test_the_upload_picker_distinguishes_the_two_revisions(): void
    {
        $this->addForm('F-HRD-03.02', 'Rev.0');
        $this->addForm('F-HRD-03.02', 'Rev.1');

        $forms = $this->actingAs($this->admin)
            ->get(route('records.index'))
            ->assertOk()
            ->viewData('sops')
            ->firstWhere('code', 'SOP-HRD-03/Rev.1')['forms'];

        $this->assertSame(
            ['F-HRD-03.02/Rev.0 — Attendance Form', 'F-HRD-03.02/Rev.1 — Attendance Form'],
            $forms->pluck('label')->all()
        );

        // matching() searches item.code, so the revision has to be in there too.
        $this->assertSame(
            ['F-HRD-03.02/Rev.0', 'F-HRD-03.02/Rev.1'],
            $forms->pluck('code')->all()
        );
    }

    /** A record filed against the old blank stays with the old blank. */
    public function test_records_stay_with_the_revision_they_were_filed_against(): void
    {
        $this->addForm('F-HRD-03.02', 'Rev.0');
        $this->addForm('F-HRD-03.02', 'Rev.1');

        $older = Form::where('current_revision', 'Rev.0')->firstOrFail();
        $newer = Form::where('current_revision', 'Rev.1')->firstOrFail();

        $record = $older->records()->create([
            'title' => 'Signed attendance sheet',
            'record_date' => '2026-01-01',
            'template_revision' => 'Rev.0',
            'file_path' => 'records/x.pdf',
            'original_filename' => 'x.pdf',
            'file_size' => 1024,
            'mime_type' => 'application/pdf',
        ]);

        $this->assertSame($older->id, $record->form_id);
        $this->assertSame(0, $newer->records()->count());

        // Deleting the newer revision must not be blocked by the older's records.
        $this->actingAs($this->admin)->delete(route('forms.destroy', $newer))->assertRedirect();
        $this->assertSame(1, $older->records()->count());
    }

    public function test_each_revision_carries_its_own_blank_template(): void
    {
        $this->addForm('F-HRD-03.02', 'Rev.0');
        $this->addForm('F-HRD-03.02', 'Rev.1');

        $older = Form::where('current_revision', 'Rev.0')->firstOrFail();

        $older->templates()->create([
            'revision' => 'Rev.0',
            'file_path' => 'templates/old.docx',
            'original_filename' => 'old.docx',
            'file_size' => 512,
            'mime_type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        ]);

        $this->assertSame(1, $older->templates()->count());
        $this->assertSame(0, Form::where('current_revision', 'Rev.1')->firstOrFail()->templates()->count());
    }
}
