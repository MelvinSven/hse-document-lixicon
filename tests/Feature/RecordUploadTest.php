<?php

namespace Tests\Feature;

use App\Models\Form;
use App\Models\Record;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * The upload gate. One file per request — the panel posts each scan separately
 * so a 40-file batch never depends on php.ini's max_file_uploads.
 */
class RecordUploadTest extends TestCase
{
    use RefreshDatabase;

    private Form $form;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->form = Form::factory()->create(['current_revision' => 'Rev.2']);
    }

    /**
     * Accept: application/json, matching the fetch in resources/js/app.js. The
     * header is what makes Laravel answer a validation failure with 422 and a
     * JSON body instead of a redirect — the panel reads response.status and
     * shows the message per row, so it has to ask for JSON.
     */
    private function upload(array $overrides = [])
    {
        return $this->actingAs($this->admin())->post(
            route('records.store', $this->form),
            array_merge([
                'file' => UploadedFile::fake()->create('scan.pdf', 200, 'application/pdf'),
                'title' => 'Signed attendance sheet',
                'record_date' => '2026-01-15',
            ], $overrides),
            ['Accept' => 'application/json']
        );
    }

    public function test_a_pdf_is_filed_and_stored(): void
    {
        $this->upload()->assertCreated()->assertJsonStructure(['id', 'title', 'duplicate_filename', 'message']);

        $record = Record::firstOrFail();

        $this->assertSame('Signed attendance sheet', $record->title);
        $this->assertSame('scan.pdf', $record->original_filename);
        Storage::disk('local')->assertExists($record->file_path);
    }

    public function test_the_upload_is_attributed_and_logged(): void
    {
        $user = $this->admin();

        $this->actingAs($user)->post(route('records.store', $this->form), [
            'file' => UploadedFile::fake()->create('scan.pdf', 100, 'application/pdf'),
            'title' => 'Attributed scan',
            'record_date' => '2026-01-15',
        ])->assertCreated();

        $this->assertSame($user->id, Record::firstOrFail()->uploaded_by);
        $this->assertDatabaseHas('activity_logs', ['action' => 'upload', 'user_id' => $user->id]);
    }

    /** The form's current revision supplies the default, per SPEC.md §3. */
    public function test_a_blank_revision_falls_back_to_the_forms_current_one(): void
    {
        $this->upload(['template_revision' => ''])->assertCreated();

        $this->assertSame('Rev.2', Record::firstOrFail()->template_revision);
    }

    /**
     * The shape the upload panel now posts: it stopped asking for a revision on
     * 2026-08-26, so the key is absent rather than blank.
     */
    public function test_an_omitted_revision_falls_back_to_the_forms_current_one(): void
    {
        $this->upload()->assertCreated();

        $this->assertSame('Rev.2', Record::firstOrFail()->template_revision);
    }

    /** Still honoured if posted — the edit screen and the API path both send it. */
    public function test_an_explicit_revision_is_kept(): void
    {
        $this->upload(['template_revision' => 'Rev.0'])->assertCreated();

        $this->assertSame('Rev.0', Record::firstOrFail()->template_revision);
    }

    public function test_the_proyek_is_filed_with_the_upload(): void
    {
        $this->upload(['proyek' => 'Proyek Menara'])->assertCreated();

        $this->assertSame('Proyek Menara', Record::firstOrFail()->proyek);
    }

    /**
     * Where a finished batch lands, since 2026-08-26. The panel files scans one
     * fetch at a time and so has no redirect of its own to carry a flash on —
     * it sends the count on the URL and the form page says it.
     */
    public function test_the_form_page_reports_what_the_panel_just_filed(): void
    {
        $this->actingAs($this->admin())
            ->get(route('forms.show', [$this->form, 'uploaded' => 3]))
            ->assertOk()
            ->assertSee('3 formulir terisi diunggah.');
    }

    public function test_one_file_is_reported_in_the_singular(): void
    {
        $this->actingAs($this->admin())
            ->get(route('forms.show', [$this->form, 'uploaded' => 1]))
            ->assertOk()
            ->assertSee('Formulir terisi diunggah.');
    }

    public function test_the_form_page_says_nothing_when_nothing_was_filed(): void
    {
        $this->actingAs($this->admin())
            ->get(route('forms.show', $this->form))
            ->assertOk()
            ->assertDontSee('formulir terisi diunggah');
    }

    /** The panel needs the form page's URL to land on. */
    public function test_the_panel_carries_the_form_page_url(): void
    {
        $this->actingAs($this->admin())
            ->get(route('records.index'))
            ->assertOk()
            ->assertSee('formUrlTemplate', false);
    }

    /**
     * The revision came off the record table on 2026-08-26, after the upload
     * panel stopped asking for one. It is still stored, and still editable on
     * the record edit screen — it is only no longer a column.
     */
    public function test_the_record_table_does_not_show_a_revision(): void
    {
        $record = Record::factory()->create([
            'form_id' => $this->form->id,
            'title' => 'Signed sheet',
            'template_revision' => 'Rev.99',
        ]);

        $this->actingAs($this->admin())
            ->get(route('forms.show', $this->form))
            ->assertOk()
            ->assertSee($record->title)
            ->assertDontSee('Rev.99');
    }

    public function test_a_non_pdf_is_refused(): void
    {
        $this->upload(['file' => UploadedFile::fake()->image('photo.jpg')])
            ->assertStatus(422)
            ->assertJsonValidationErrors('file');

        $this->assertSame(0, Record::count());
    }

    /** Extension alone is not enough — the mimetypes rule checks the bytes. */
    public function test_a_renamed_non_pdf_is_refused(): void
    {
        $this->upload(['file' => UploadedFile::fake()->create('disguised.pdf', 50, 'image/png')])
            ->assertStatus(422)
            ->assertJsonValidationErrors('file');
    }

    public function test_a_file_over_one_hundred_megabytes_is_refused(): void
    {
        $this->upload(['file' => UploadedFile::fake()->create('huge.pdf', 102401, 'application/pdf')])
            ->assertStatus(422)
            ->assertJsonValidationErrors('file');
    }

    public function test_a_file_at_the_limit_is_accepted(): void
    {
        $this->upload(['file' => UploadedFile::fake()->create('big.pdf', 102400, 'application/pdf')])
            ->assertCreated();
    }

    public function test_a_title_and_a_record_date_are_required(): void
    {
        $this->upload(['title' => '', 'record_date' => ''])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['title', 'record_date']);
    }

    /** record_date is when the form was filled, so it cannot be in the future. */
    public function test_a_future_record_date_is_refused(): void
    {
        $this->upload(['record_date' => now()->addDay()->toDateString()])
            ->assertStatus(422)
            ->assertJsonValidationErrors('record_date');
    }

    public function test_todays_date_is_accepted(): void
    {
        $this->upload(['record_date' => now()->toDateString()])->assertCreated();
    }

    public function test_a_file_is_required(): void
    {
        $this->actingAs($this->admin())
            ->post(
                route('records.store', $this->form),
                ['title' => 'No file', 'record_date' => '2026-01-15'],
                ['Accept' => 'application/json']
            )
            ->assertStatus(422)
            ->assertJsonValidationErrors('file');
    }

    /**
     * Duplicates are permitted; a warning shows. The JSON shape matters —
     * resources/js/app.js reads duplicate_filename and message per row.
     */
    public function test_a_repeated_filename_uploads_with_a_warning(): void
    {
        $this->upload()->assertCreated()->assertJson(['duplicate_filename' => false, 'message' => 'Terunggah.']);

        $this->upload(['title' => 'Second copy'])
            ->assertCreated()
            ->assertJson(['duplicate_filename' => true])
            ->assertJsonFragment(['message' => 'Terunggah. Catatan: berkas bernama scan.pdf sudah ada pada formulir ini.']);

        $this->assertSame(2, Record::count());
    }

    /** The warning is per form, not per archive. */
    public function test_the_same_filename_under_another_form_is_not_a_duplicate(): void
    {
        $this->upload()->assertCreated();

        $other = Form::factory()->create();

        $this->actingAs($this->admin())
            ->post(route('records.store', $other), [
                'file' => UploadedFile::fake()->create('scan.pdf', 100, 'application/pdf'),
                'title' => 'Elsewhere',
                'record_date' => '2026-01-15',
            ], ['Accept' => 'application/json'])
            ->assertCreated()
            ->assertJson(['duplicate_filename' => false]);
    }

    public function test_files_are_stored_under_their_form(): void
    {
        $this->upload()->assertCreated();

        $this->assertStringStartsWith("records/{$this->form->id}/", Record::firstOrFail()->file_path);
    }
}
