<?php

namespace Tests\Feature;

use App\Models\Form;
use App\Models\Sop;
use App\Models\SopDocument;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * The SOP document: the signed procedure PDF a master-list row stands for.
 *
 * Filed by Admin and HRD from the SOP's own page, downloaded by every role the
 * SOP's code was granted to, from that page or from the master list.
 */
class SopDocumentTest extends TestCase
{
    use RefreshDatabase;

    private Sop $sop;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->sop = Sop::factory()->create(['sop_code' => 'SOP-ENG-01', 'current_revision' => 'Rev.3']);
    }

    private function fileDocument(UploadedFile $file, ?User $as = null)
    {
        return $this->actingAs($as ?? $this->admin())
            ->post(route('documents.store', $this->sop), ['document' => $file]);
    }

    private function pdf(string $name = 'prosedur.pdf', int $kilobytes = 120): UploadedFile
    {
        return UploadedFile::fake()->create($name, $kilobytes, 'application/pdf');
    }

    public function test_an_admin_files_a_pdf(): void
    {
        $this->fileDocument($this->pdf())
            ->assertRedirect()
            ->assertSessionHas('status', "Dokumen SOP diunggah untuk {$this->sop->codeWithRevision()}.");

        $this->assertSame(1, $this->sop->documents()->count());
    }

    /** The other half of the brief: HRD files one without being an Admin. */
    public function test_hrd_files_a_pdf(): void
    {
        $this->fileDocument($this->pdf(), $this->fullAccessMember())->assertRedirect();

        $this->assertSame(1, $this->sop->documents()->count());
    }

    /**
     * The procedure is the controlled document every form beneath it derives
     * from, so filing one follows the register's own shape: full access only,
     * even for a department that was granted this very code.
     */
    public function test_a_granted_department_cannot_file_one(): void
    {
        $member = $this->member(['SOP-ENG-01'], 'engineering');

        $this->fileDocument($this->pdf(), $member)->assertForbidden();

        $this->assertSame(0, $this->sop->documents()->count());
    }

    public function test_a_word_file_is_not_an_sop_document(): void
    {
        $this->fileDocument(UploadedFile::fake()->create('prosedur.docx', 60))
            ->assertSessionHasErrors(['document' => 'Dokumen SOP harus berupa berkas PDF.']);

        $this->assertSame(0, $this->sop->documents()->count());
    }

    /** The extension is not the claim that matters — the sniffed type is. */
    public function test_a_disguised_pdf_is_refused(): void
    {
        $this->fileDocument(UploadedFile::fake()->create('disguised.pdf', 50, 'image/png'))
            ->assertSessionHasErrors('document');

        $this->assertSame(0, $this->sop->documents()->count());
    }

    public function test_a_document_over_one_hundred_megabytes_is_refused(): void
    {
        $this->fileDocument($this->pdf('huge.pdf', 102401))->assertSessionHasErrors('document');
    }

    public function test_the_document_is_stamped_stored_attributed_and_logged(): void
    {
        $admin = $this->admin();

        $this->fileDocument($this->pdf('prosedur-teknik.pdf'), $admin);

        $document = $this->sop->documents()->firstOrFail();

        $this->assertSame('Rev.3', $document->revision);
        $this->assertSame('prosedur-teknik.pdf', $document->original_filename);
        $this->assertSame($admin->id, $document->uploaded_by);
        Storage::disk('local')->assertExists($document->file_path);

        $this->assertDatabaseHas('activity_logs', [
            'action' => 'upload',
            'subject_type' => 'SopDocument',
            'description' => "Mengunggah dokumen SOP prosedur-teknik.pdf untuk {$this->sop->codeWithRevision()}",
        ]);
    }

    /** The private disk, never public — nothing here is reachable by URL. */
    public function test_the_file_lands_under_the_sops_own_folder(): void
    {
        $this->fileDocument($this->pdf());

        $this->assertStringStartsWith(
            "sop-documents/{$this->sop->id}/",
            $this->sop->documents()->firstOrFail()->file_path
        );
    }

    /** Documents are never overwritten — a new upload is a new row. */
    public function test_a_second_upload_becomes_the_current_document(): void
    {
        $this->fileDocument($this->pdf('v1.pdf'));
        $this->fileDocument($this->pdf('v2.pdf'));

        $this->assertSame(2, $this->sop->documents()->count());
        $this->assertSame('v2.pdf', $this->sop->fresh()->currentDocument->original_filename);
    }

    /**
     * Unlike a blank, the number does not move. Reissuing the procedure means
     * filing a second SOP row; re-uploading here corrects the file.
     */
    public function test_a_second_upload_keeps_the_sops_revision(): void
    {
        $this->fileDocument($this->pdf('v1.pdf'));
        $this->fileDocument($this->pdf('v2.pdf'));

        $this->assertSame(['Rev.3', 'Rev.3'], $this->sop->documents()->pluck('revision')->all());
        $this->assertSame('Rev.3', $this->sop->fresh()->current_revision);
    }

    public function test_a_granted_department_downloads_the_document(): void
    {
        $this->fileDocument($this->pdf('prosedur-teknik.pdf'));
        $member = $this->member(['SOP-ENG-01'], 'engineering');

        $this->actingAs($member)
            ->get(route('documents.download', $this->sop->documents()->firstOrFail()))
            ->assertOk()
            ->assertDownload('prosedur-teknik.pdf');
    }

    /**
     * Inline view (2026-08-28), offered beside the download on the SOP's page
     * and in the master list's Aksi column. Same policy as the download.
     */
    public function test_a_granted_department_views_the_document_inline(): void
    {
        $this->fileDocument($this->pdf('prosedur-teknik.pdf'));
        $member = $this->member(['SOP-ENG-01'], 'engineering');

        $response = $this->actingAs($member)
            ->get(route('documents.view', $this->sop->documents()->firstOrFail()))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->assertStringContainsString('inline', $response->headers->get('content-disposition'));
    }

    public function test_an_ungranted_role_cannot_view_the_document(): void
    {
        $this->fileDocument($this->pdf());
        $outsider = $this->member(['SOP-HSE-01'], 'hse');

        $this->actingAs($outsider)
            ->get(route('documents.view', $this->sop->documents()->firstOrFail()))
            ->assertForbidden();
    }

    public function test_a_missing_file_is_a_404_on_the_inline_view(): void
    {
        $document = SopDocument::factory()->create(['sop_id' => $this->sop->id]);

        $this->actingAs($this->admin())
            ->get(route('documents.view', $document))
            ->assertNotFound();
    }

    /**
     * The view sits beside the download in the Dokumen SOP column since
     * 2026-09-01. It was one column further right, in Aksi, where it stood
     * among the controls that act on the row rather than on the file; Aksi's
     * own Lihat now opens the SOP's page.
     */
    public function test_the_master_list_offers_a_view_action_for_the_document(): void
    {
        $this->fileDocument($this->pdf());
        $document = $this->sop->documents()->firstOrFail();

        $this->actingAs($this->member(['SOP-ENG-01'], 'engineering'))
            ->get(route('sops.index'))
            ->assertOk()
            ->assertSee(route('documents.view', $document), false)
            ->assertSee(route('documents.download', $document), false);
    }

    /** The master list narrows what is listed; this is what holds behind it. */
    public function test_an_ungranted_role_cannot_download_the_document(): void
    {
        $this->fileDocument($this->pdf());
        $outsider = $this->member(['SOP-HSE-01'], 'hse');

        $this->actingAs($outsider)
            ->get(route('documents.download', $this->sop->documents()->firstOrFail()))
            ->assertForbidden();
    }

    public function test_a_missing_file_is_a_404(): void
    {
        $document = SopDocument::factory()->create(['sop_id' => $this->sop->id]);

        $this->actingAs($this->admin())
            ->get(route('documents.download', $document))
            ->assertNotFound();
    }

    public function test_deleting_takes_the_file_with_it(): void
    {
        $this->fileDocument($this->pdf());
        $document = $this->sop->documents()->firstOrFail();

        $this->actingAs($this->admin())
            ->delete(route('documents.destroy', $document))
            ->assertRedirect();

        Storage::disk('local')->assertMissing($document->file_path);
        $this->assertSame(0, $this->sop->documents()->count());
    }

    public function test_deleting_the_newest_promotes_the_one_beneath_it(): void
    {
        $this->fileDocument($this->pdf('v1.pdf'));
        $this->fileDocument($this->pdf('v2.pdf'));

        $this->actingAs($this->admin())
            ->delete(route('documents.destroy', $this->sop->documents()->firstOrFail()));

        $this->assertSame('v1.pdf', $this->sop->fresh()->currentDocument->original_filename);
    }

    /**
     * Deliberately unlike FormTemplatePolicy::delete, which follows the SOP and
     * so leaves a department able to delete a blank it cannot replace
     * (SPEC.md §11). Whoever files this document is who unfiles it.
     */
    public function test_a_granted_department_cannot_delete_the_document(): void
    {
        $this->fileDocument($this->pdf());
        $member = $this->member(['SOP-ENG-01'], 'engineering');

        $this->actingAs($member)
            ->delete(route('documents.destroy', $this->sop->documents()->firstOrFail()))
            ->assertForbidden();

        $this->assertSame(1, $this->sop->documents()->count());
    }

    /** Rows cascade with the SOP; the files on disk have to be told. */
    public function test_deleting_the_sop_takes_the_document_file(): void
    {
        $this->fileDocument($this->pdf());
        $path = $this->sop->documents()->firstOrFail()->file_path;

        $this->actingAs($this->admin())
            ->delete(route('sops.destroy', $this->sop))
            ->assertRedirect(route('sops.index'));

        Storage::disk('local')->assertMissing($path);
        $this->assertDatabaseCount('sop_documents', 0);
    }

    public function test_the_master_list_offers_the_document_to_a_granted_department(): void
    {
        $this->fileDocument($this->pdf('prosedur-teknik.pdf'));
        $member = $this->member(['SOP-ENG-01'], 'engineering');
        $document = $this->sop->documents()->firstOrFail();

        $this->actingAs($member)
            ->get(route('sops.index'))
            ->assertOk()
            ->assertSee('Dokumen SOP')
            ->assertSee(route('documents.download', $document));
    }

    public function test_the_master_list_says_so_when_there_is_no_document(): void
    {
        Form::factory()->create(['sop_id' => $this->sop->id]);

        $this->actingAs($this->member(['SOP-ENG-01'], 'engineering'))
            ->get(route('sops.index'))
            ->assertOk()
            ->assertSee('Tidak ada');
    }

    /**
     * The gap is seen on the register, so it is closed there (2026-09-01). The
     * cell that used to read "Tidak ada" for a role that may file one is now
     * the same one-click upload the SOP's own page carries.
     */
    public function test_the_master_list_offers_the_upload_when_there_is_no_document(): void
    {
        $this->actingAs($this->admin())
            ->get(route('sops.index'))
            ->assertOk()
            ->assertSee(route('documents.store', $this->sop))
            // The cell's own markup, not the bare phrase: the finder's two
            // empty-state messages start with "Tidak ada" and are in the DOM
            // on every render.
            ->assertDontSee('text-ink-400">Tidak ada</span>', false);
    }

    public function test_the_master_lists_upload_is_gone_once_a_document_is_filed(): void
    {
        $this->fileDocument($this->pdf('prosedur-teknik.pdf'));
        $document = $this->sop->documents()->firstOrFail();

        $this->actingAs($this->admin())
            ->get(route('sops.index'))
            ->assertOk()
            ->assertSee(route('documents.download', $document))
            ->assertDontSee(route('documents.store', $this->sop));
    }

    /** An Unggah that SopDocumentPolicy::create would refuse is a trap. */
    public function test_the_master_list_offers_no_upload_to_a_granted_department(): void
    {
        $this->actingAs($this->member(['SOP-ENG-01'], 'engineering'))
            ->get(route('sops.index'))
            ->assertOk()
            ->assertSee('Tidak ada')
            ->assertDontSee(route('documents.store', $this->sop));
    }

    public function test_the_sop_page_offers_the_upload_to_full_access_only(): void
    {
        $this->actingAs($this->admin())
            ->get(route('sops.show', $this->sop))
            ->assertOk()
            ->assertSee('Dokumen SOP')
            ->assertSee(route('documents.store', $this->sop));

        $this->actingAs($this->member(['SOP-ENG-01'], 'engineering'))
            ->get(route('sops.show', $this->sop))
            ->assertOk()
            ->assertSee('Dokumen SOP')
            ->assertDontSee(route('documents.store', $this->sop));
    }

    public function test_the_sop_page_lists_the_document_with_a_download(): void
    {
        $this->fileDocument($this->pdf('prosedur-teknik.pdf'));
        $document = $this->sop->documents()->firstOrFail();

        $this->actingAs($this->member(['SOP-ENG-01'], 'engineering'))
            ->get(route('sops.show', $this->sop))
            ->assertOk()
            ->assertSee('prosedur-teknik.pdf')
            ->assertSee(route('documents.download', $document))
            // The delete route, not the URL: documents.destroy is a prefix of
            // documents.download, so a URL assertion here proves nothing.
            ->assertDontSee('Hapus prosedur-teknik.pdf');
    }
}
