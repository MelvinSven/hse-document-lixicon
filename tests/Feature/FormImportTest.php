<?php

namespace Tests\Feature;

use App\Models\Sop;
use App\Services\FormImport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Impor Formulir and forms:import: many forms under one SOP, each created from
 * its blank's filename, with the blank filed on it.
 */
class FormImportTest extends TestCase
{
    use RefreshDatabase;

    private Sop $sop;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->sop = Sop::factory()->create(['sop_code' => 'WI-HSE-002', 'current_revision' => 'Rev.0']);
    }

    private function import(string $filename, $user = null)
    {
        return $this->actingAs($user ?? $this->admin())
            ->postJson(route('forms.import', $this->sop), [
                'template' => UploadedFile::fake()->create($filename, 30),
            ]);
    }

    public function test_the_filename_is_read_into_code_revision_and_name(): void
    {
        $this->assertSame(
            ['code' => 'F-WI-002.21', 'revision' => 'Rev.0', 'name' => 'Checklist Kendaraan Roda Empat (Mobil)'],
            FormImport::parse('F-WI-002.21.Rev.0 - Checklist Kendaraan Roda Empat (Mobil).xlsx')
        );
        $this->assertNull(FormImport::parse('F-WI-002.08.Rev.0 - Checklist Mesin Bar Bending.lnk'));
        $this->assertNull(FormImport::parse('Checklist APAR.docx'));
    }

    public function test_a_blank_creates_its_form_and_is_filed_on_it(): void
    {
        $this->import('F-WI-002.01.Rev.0 - Checklist APAR.docx')->assertOk()->assertJson(['status' => 'filed']);

        $form = $this->sop->forms()->sole();
        $this->assertSame(['F-WI-002.01', 'Checklist APAR', 'Rev.0'], [$form->form_code, $form->form_name, $form->current_revision]);
        $template = $form->templates()->sole();
        $this->assertSame('Rev.0', $template->revision);
        Storage::disk('local')->assertExists($template->file_path);
        $this->assertStringStartsWith("templates/{$form->id}/", $template->file_path);
    }

    public function test_the_same_blank_twice_is_skipped_not_reissued(): void
    {
        $this->import('F-WI-002.01.Rev.0 - Checklist APAR.docx');
        $this->import('F-WI-002.01.Rev.0 - Checklist APAR.docx')->assertOk()->assertJson(['status' => 'skipped']);

        $this->assertSame(1, $this->sop->forms()->sole()->templates()->count());
    }

    public function test_an_unrecognised_filename_is_refused(): void
    {
        $this->import('checklist.docx')->assertStatus(422);

        $this->assertSame(0, $this->sop->forms()->count());
    }

    public function test_a_role_without_full_access_cannot_import(): void
    {
        $this->import('F-WI-002.01.Rev.0 - Checklist APAR.docx', $this->member(['WI-HSE-002']))->assertForbidden();

        $this->assertSame(0, $this->sop->forms()->count());
    }

    public function test_the_command_imports_a_folder_and_skips_what_it_cannot_read(): void
    {
        $dir = sys_get_temp_dir().'/form-import-'.uniqid();
        mkdir($dir);
        file_put_contents("{$dir}/F-WI-002.01.Rev.0 - Checklist APAR.docx", 'x');
        file_put_contents("{$dir}/F-WI-002.02.Rev.0 - Checklist P3K.docx", 'x');
        file_put_contents("{$dir}/shortcut.lnk", 'x');
        $admin = $this->admin();

        $this->artisan('forms:import', ['sop' => 'WI-HSE-002', 'dir' => $dir, '--user' => $admin->username])
            ->assertFailed();

        $this->assertSame(['F-WI-002.01', 'F-WI-002.02'], $this->sop->forms()->orderBy('form_code')->pluck('form_code')->all());
        array_map('unlink', glob("{$dir}/*"));
        rmdir($dir);
    }

    public function test_the_command_creates_a_missing_sop_when_named(): void
    {
        $dir = sys_get_temp_dir().'/form-import-'.uniqid();
        mkdir($dir);
        file_put_contents("{$dir}/F-WI-009.01.Rev.0 - Checklist.docx", 'x');

        $this->artisan('forms:import', [
            'sop' => 'WI-HSE-009/Rev.0', 'dir' => $dir, '--user' => $this->admin()->username, '--name' => 'Inspeksi',
        ])->assertSuccessful();

        $this->assertSame(1, Sop::where('sop_code', 'WI-HSE-009')->sole()->forms()->count());
        array_map('unlink', glob("{$dir}/*"));
        rmdir($dir);
    }
}
