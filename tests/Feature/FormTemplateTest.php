<?php

namespace Tests\Feature;

use App\Models\Form;
use App\Models\FormTemplate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Blank templates: the Word or Excel document a user downloads, prints, and
 * fills in by hand. The filled, signed, scanned result comes back as a Record.
 */
class FormTemplateTest extends TestCase
{
    use RefreshDatabase;

    private Form $form;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->form = Form::factory()->create(['current_revision' => 'Rev.3']);
    }

    private function uploadBlank(UploadedFile $file)
    {
        return $this->actingAs($this->admin())
            ->post(route('templates.store', $this->form), ['template' => $file]);
    }

    public function test_a_word_blank_is_accepted(): void
    {
        $this->uploadBlank(UploadedFile::fake()->create('attendance.docx', 60))
            ->assertRedirect()
            ->assertSessionHas('status', "Formulir template diunggah untuk {$this->form->codeWithRevision()} sebagai Rev.3.");
    }

    public function test_an_excel_blank_is_accepted(): void
    {
        $this->uploadBlank(UploadedFile::fake()->create('matrix.xlsx', 60))->assertRedirect();

        $this->assertSame(1, $this->form->templates()->count());
    }

    /**
     * PDF joined Word and Excel on 2026-08-28. A blank that arrives from the
     * printer as a PDF is still a blank — it is printed and filled in by hand
     * exactly as the other two are.
     */
    public function test_a_pdf_blank_is_accepted(): void
    {
        $this->uploadBlank(UploadedFile::fake()->create('scan.pdf', 60, 'application/pdf'))
            ->assertRedirect();

        $this->assertSame(1, $this->form->templates()->count());
    }

    /** The column says PDF rather than falling through to the Excel default. */
    public function test_a_pdf_blank_is_labelled_pdf(): void
    {
        $this->uploadBlank(UploadedFile::fake()->create('scan.pdf', 60, 'application/pdf'));

        $this->assertSame('PDF', $this->form->templates()->first()->kind());
    }

    public function test_the_rejection_message_names_the_accepted_types(): void
    {
        $this->uploadBlank(UploadedFile::fake()->image('photo.jpg'))
            ->assertSessionHasErrors([
                'template' => 'Formulir template harus berupa berkas Word, Excel, atau PDF (.doc, .docx, .xls, .xlsx, .pdf).',
            ]);
    }

    public function test_a_blank_over_one_hundred_megabytes_is_refused(): void
    {
        $this->uploadBlank(UploadedFile::fake()->create('huge.docx', 102401))
            ->assertSessionHasErrors('template');
    }

    /** The first blank is stamped with whatever revision the form is on. */
    public function test_the_first_blank_takes_the_forms_current_revision(): void
    {
        $this->uploadBlank(UploadedFile::fake()->create('attendance.docx', 60));

        $template = $this->form->templates()->firstOrFail();

        $this->assertSame('Rev.3', $template->revision);
        $this->assertSame('attendance.docx', $template->original_filename);
        Storage::disk('local')->assertExists($template->file_path);
    }

    public function test_uploading_a_blank_is_attributed_and_logged(): void
    {
        $user = $this->admin();

        $this->actingAs($user)->post(route('templates.store', $this->form), [
            'template' => UploadedFile::fake()->create('attendance.docx', 60),
        ]);

        $this->assertSame($user->id, $this->form->templates()->firstOrFail()->uploaded_by);
        $this->assertDatabaseHas('activity_logs', ['action' => 'upload', 'subject_type' => 'FormTemplate']);
    }

    /** Templates are never overwritten — a new upload is a new row. */
    public function test_a_second_upload_becomes_the_current_blank(): void
    {
        $this->uploadBlank(UploadedFile::fake()->create('v1.docx', 60));
        $this->uploadBlank(UploadedFile::fake()->create('v2.docx', 60));

        $this->assertSame(2, $this->form->templates()->count());
        $this->assertSame('v2.docx', $this->form->fresh()->currentTemplate->original_filename);
    }

    /**
     * The point of the whole feature: a re-upload is a reissue, and the number
     * moves without anybody typing it.
     */
    public function test_a_second_upload_takes_the_next_revision(): void
    {
        $this->uploadBlank(UploadedFile::fake()->create('v1.docx', 60));
        $this->uploadBlank(UploadedFile::fake()->create('v2.docx', 60));
        $this->uploadBlank(UploadedFile::fake()->create('v3.docx', 60));

        $this->assertSame(
            ['Rev.5', 'Rev.4', 'Rev.3'],
            $this->form->templates()->pluck('revision')->all()
        );
    }

    public function test_the_new_revision_is_reported_and_logged(): void
    {
        $this->uploadBlank(UploadedFile::fake()->create('v1.docx', 60));

        $this->uploadBlank(UploadedFile::fake()->create('v2.docx', 60))
            ->assertSessionHas('status', "Formulir template diunggah untuk {$this->form->codeWithRevision()} sebagai Rev.4.");

        $this->assertDatabaseHas('activity_logs', [
            'action' => 'upload',
            'description' => "Mengunggah formulir template v2.docx (Rev.4) untuk {$this->form->codeWithRevision()}",
        ]);
    }

    /** The register entry does not move — only the blank is reissued. */
    public function test_the_forms_own_revision_is_left_alone(): void
    {
        $this->uploadBlank(UploadedFile::fake()->create('v1.docx', 60));
        $this->uploadBlank(UploadedFile::fake()->create('v2.docx', 60));

        $this->assertSame('Rev.3', $this->form->fresh()->current_revision);
    }

    public function test_deleting_the_newest_blank_hands_its_number_back(): void
    {
        $this->uploadBlank(UploadedFile::fake()->create('v1.docx', 60));
        $this->uploadBlank(UploadedFile::fake()->create('v2.docx', 60));

        $this->actingAs($this->admin())
            ->delete(route('templates.destroy', $this->form->templates()->firstOrFail()));

        $this->uploadBlank(UploadedFile::fake()->create('v2-again.docx', 60));

        $this->assertSame('Rev.4', $this->form->templates()->firstOrFail()->revision);
        $this->assertSame('v2-again.docx', $this->form->templates()->firstOrFail()->original_filename);
    }

    public function test_the_form_page_announces_the_next_revision(): void
    {
        $this->uploadBlank(UploadedFile::fake()->create('v1.docx', 60));

        $this->actingAs($this->admin())
            ->get(route('forms.show', $this->form))
            ->assertOk()
            ->assertSee('Unggahan berikutnya dicatat sebagai')
            ->assertSee('Rev.4');
    }

    #[DataProvider('revisionSequences')]
    public function test_the_trailing_number_is_what_moves(string $from, string $to): void
    {
        $this->assertSame($to, FormTemplate::nextRevision($from));
    }

    public static function revisionSequences(): array
    {
        return [
            'plain' => ['Rev.0', 'Rev.1'],
            'carrying' => ['Rev.9', 'Rev.10'],
            'two digits' => ['Rev.10', 'Rev.11'],
            'zero padded' => ['Rev.09', 'Rev.10'],
            'no prefix' => ['7', '8'],
            'date scheme' => ['2024-03', '2024-04'],
            'suffix kept' => ['Rev.1a', 'Rev.2a'],
            'no number at all' => ['Rev.A', 'Rev.A'],
            'empty' => ['', ''],
        ];
    }

    /**
     * Issuing a blank narrowed to full access on 2026-08-27
     * (PRs/revision-2.md): a blank is the controlled document a whole
     * department prints from, so Admin and HRD put one on file and nobody else.
     */
    public function test_a_department_role_cannot_upload_a_blank(): void
    {
        $member = $this->member([$this->form->sop->sop_code], 'hse');

        $this->actingAs($member)
            ->post(route('templates.store', $this->form), [
                'template' => UploadedFile::fake()->create('attendance.docx', 60),
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('form_templates', 0);
    }

    /** The HRD shape: every document, no administration, and blanks included. */
    public function test_a_full_access_role_can_upload_a_blank(): void
    {
        $this->actingAs($this->fullAccessMember())
            ->post(route('templates.store', $this->form), [
                'template' => UploadedFile::fake()->create('attendance.docx', 60),
            ])
            ->assertRedirect();

        $this->assertDatabaseCount('form_templates', 1);
    }

    /** Reading one is unchanged: a granted department still prints from it. */
    public function test_a_department_role_may_still_download_a_blank(): void
    {
        $template = FormTemplate::factory()->create(['form_id' => $this->form->id]);
        Storage::disk('local')->put($template->file_path, 'x');

        $this->actingAs($this->member([$this->form->sop->sop_code], 'hse'))
            ->get(route('templates.download', $template))
            ->assertOk();
    }

    /** And the button goes with the rule, on both screens that carry it. */
    public function test_the_upload_button_is_hidden_from_a_department(): void
    {
        $member = $this->member([$this->form->sop->sop_code], 'hse');
        $label = 'Unggah formulir template untuk '.$this->form->codeWithRevision();

        $this->actingAs($member)->get(route('forms.show', $this->form))->assertOk()->assertDontSee($label);
        $this->actingAs($member)->get(route('sops.show', $this->form->sop))->assertOk()->assertDontSee($label);

        $this->actingAs($this->admin())->get(route('forms.show', $this->form))->assertOk()->assertSee($label);
        $this->actingAs($this->admin())->get(route('sops.show', $this->form->sop))->assertOk()->assertSee($label);
    }

    public function test_a_blank_downloads_as_an_attachment(): void
    {
        $this->uploadBlank(UploadedFile::fake()->create('attendance.docx', 60));
        $template = $this->form->templates()->firstOrFail();

        $response = $this->actingAs($this->admin())->get(route('templates.download', $template));

        $response->assertOk();
        $this->assertStringContainsString('attachment', $response->headers->get('Content-Disposition'));
        $this->assertStringContainsString('attendance.docx', $response->headers->get('Content-Disposition'));
    }

    /**
     * The reading half, added beside Unduh: a PDF blank opens in the browser
     * rather than landing in the downloads folder.
     */
    public function test_a_pdf_blank_is_served_inline(): void
    {
        $this->uploadBlank(UploadedFile::fake()->create('scan.pdf', 60, 'application/pdf'));
        $template = $this->form->templates()->firstOrFail();

        $response = $this->actingAs($this->admin())->get(route('templates.view', $template));

        $response->assertOk();
        $this->assertSame('application/pdf', $response->headers->get('Content-Type'));
        $this->assertStringContainsString('inline', $response->headers->get('Content-Disposition'));
        $this->assertStringContainsString('scan.pdf', $response->headers->get('Content-Disposition'));
    }

    /** A granted department reads the blank it prints from, as it downloads it. */
    public function test_a_department_role_may_view_a_pdf_blank(): void
    {
        $this->uploadBlank(UploadedFile::fake()->create('scan.pdf', 60, 'application/pdf'));
        $template = $this->form->templates()->firstOrFail();

        $this->actingAs($this->member([$this->form->sop->sop_code], 'hse'))
            ->get(route('templates.view', $template))
            ->assertOk();
    }

    /** An ungranted role is refused the read, exactly as it is the download. */
    public function test_an_ungranted_role_may_not_view_a_blank(): void
    {
        $this->uploadBlank(UploadedFile::fake()->create('scan.pdf', 60, 'application/pdf'));
        $template = $this->form->templates()->firstOrFail();

        $this->actingAs($this->member(['SOP-QC-01'], 'qc'))
            ->get(route('templates.view', $template))
            ->assertForbidden();
    }

    /**
     * Word and Excel are a 404 on the read route, not a silent download. No
     * browser renders them, so the Lihat control is never drawn for one and a
     * URL typed past it is answering a question the screen did not ask.
     */
    #[DataProvider('unviewableBlanks')]
    public function test_a_blank_the_browser_cannot_render_is_not_viewable(string $filename): void
    {
        $this->uploadBlank(UploadedFile::fake()->create($filename, 60));
        $template = $this->form->templates()->firstOrFail();

        $this->actingAs($this->admin())->get(route('templates.view', $template))->assertNotFound();
    }

    public static function unviewableBlanks(): array
    {
        return [
            'word' => ['attendance.docx'],
            'excel' => ['matrix.xlsx'],
        ];
    }

    /** And the control follows the format, on all three screens that list a blank. */
    public function test_the_view_button_is_drawn_only_for_a_pdf_blank(): void
    {
        $this->uploadBlank(UploadedFile::fake()->create('attendance.docx', 60));
        $word = $this->form->templates()->firstOrFail();

        $this->actingAs($this->admin())->get(route('forms.show', $this->form))
            ->assertOk()->assertDontSee(route('templates.view', $word), false);
        $this->actingAs($this->admin())->get(route('sops.show', $this->form->sop))
            ->assertOk()->assertDontSee(route('templates.view', $word), false);

        $this->uploadBlank(UploadedFile::fake()->create('scan.pdf', 60, 'application/pdf'));
        $pdf = $this->form->fresh()->currentTemplate;

        $this->actingAs($this->admin())->get(route('forms.show', $this->form))
            ->assertOk()->assertSee(route('templates.view', $pdf), false);
        $this->actingAs($this->admin())->get(route('sops.show', $this->form->sop))
            ->assertOk()->assertSee(route('templates.view', $pdf), false);
        $this->actingAs($this->admin())->get(route('sops.index'))
            ->assertOk()->assertSee(route('templates.view', $pdf), false);
    }

    public function test_a_pdf_blank_whose_file_is_gone_is_a_404(): void
    {
        $template = FormTemplate::factory()->create([
            'form_id' => $this->form->id,
            'original_filename' => 'gone.pdf',
            'mime_type' => 'application/pdf',
        ]);

        $this->actingAs($this->admin())->get(route('templates.view', $template))->assertNotFound();
    }

    public function test_a_blank_whose_file_is_gone_is_a_404(): void
    {
        $template = FormTemplate::factory()->create(['form_id' => $this->form->id]);

        $this->actingAs($this->admin())->get(route('templates.download', $template))->assertNotFound();
    }

    /**
     * Deleting the newest version promotes the one beneath it: whatever remains
     * most recent is what the master list offers.
     */
    public function test_deleting_the_current_blank_promotes_the_previous_one(): void
    {
        $this->uploadBlank(UploadedFile::fake()->create('v1.docx', 60));
        $this->uploadBlank(UploadedFile::fake()->create('v2.docx', 60));

        $current = $this->form->fresh()->currentTemplate;
        $path = $current->file_path;

        $this->actingAs($this->admin())
            ->delete(route('templates.destroy', $current))
            ->assertRedirect()
            ->assertSessionHas('status', 'Formulir template v2.docx dihapus.');

        Storage::disk('local')->assertMissing($path);
        $this->assertSame('v1.docx', $this->form->fresh()->currentTemplate->original_filename);
    }

    public function test_deleting_the_only_blank_leaves_the_form_with_none(): void
    {
        $this->uploadBlank(UploadedFile::fake()->create('only.docx', 60));
        $template = $this->form->templates()->firstOrFail();

        $this->actingAs($this->admin())->delete(route('templates.destroy', $template))->assertRedirect();

        $this->assertNull($this->form->fresh()->currentTemplate);
    }

    public function test_the_sop_page_offers_the_blank_for_download(): void
    {
        $this->uploadBlank(UploadedFile::fake()->create('attendance.docx', 60));

        $this->actingAs($this->admin())
            ->get(route('sops.show', $this->form->sop))
            ->assertOk()
            ->assertSee('attendance.docx');
    }

    public function test_a_form_with_no_blank_shows_none(): void
    {
        $this->actingAs($this->admin())
            ->get(route('sops.show', $this->form->sop))
            ->assertOk()
            ->assertSee('Tidak ada');
    }
}
