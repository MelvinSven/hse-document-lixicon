<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\Tbm;
use App\Models\TbmPhoto;
use App\Models\TbmTemplate;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * TBM report templates, one set per project (2026-12-11). Saved from the
 * report form, offered on the create screen to accounts on the same project.
 */
class TbmTemplateTest extends TestCase
{
    use RefreshDatabase;

    private function officer(Project $project): User
    {
        $user = $this->member([], 'hse');
        $user->role->update(['can_tbm' => true]);
        $user->update(['project_id' => $project->id]);

        return $user->fresh();
    }

    private function payload(array $overrides = []): array
    {
        return array_replace([
            'template_name' => 'TBM Harian',
            'nomor_dokumen' => 'F-COMM-01.03.Rev.0',
            'nomor_tbm' => 'TBM-007',
            'proyek' => 'Gedung A',
            'tanggal' => '2026-11-10',
            'lokasi' => 'Lantai 3',
            'cuaca' => 'Cerah',
            'materi' => ['Penggunaan APD'],
            'groups' => [['name' => 'PT Lixicon', 'rows' => [['jabatan' => 'Supervisor', 'jumlah' => 2]]]],
        ], $overrides);
    }

    public function test_a_template_is_saved_for_the_accounts_project_and_fills_the_create_form(): void
    {
        $project = Project::create(['name' => 'Gedung A']);
        $officer = $this->officer($project);

        $this->actingAs($officer)->postJson(route('tbm.templates.store'), $this->payload() + ['project_id' => 999])
            ->assertCreated();

        $template = TbmTemplate::sole();
        $this->assertSame($project->id, $template->project_id);
        $this->assertSame([
            'nomor_dokumen' => 'F-COMM-01.03.Rev.0', 'proyek' => 'Gedung A', 'lokasi' => 'Lantai 3', 'cuaca' => 'Cerah',
            'nomor_tbm' => 'TBM-007', 'materi' => ['Penggunaan APD'],
            'manpower' => [['name' => 'PT Lixicon', 'rows' => [['jabatan' => 'Supervisor', 'jumlah' => 2]]]],
        ], $template->data);
        $this->assertSame(0, Tbm::count());

        // A colleague on the same project sees and uses it.
        $this->actingAs($this->officer($project))->get(route('tbm.create', ['template' => $template->id]))
            ->assertOk()
            ->assertSee('Template TBM Gedung A')
            ->assertSee('TBM Harian')
            ->assertSee('value="Lantai 3"', false)
            ->assertSee('<option value="Gedung A" selected', false)
            ->assertSee('Penggunaan APD');
    }

    public function test_the_same_name_replaces_the_template(): void
    {
        $officer = $this->officer(Project::create(['name' => 'Gedung A']));

        $this->actingAs($officer)->postJson(route('tbm.templates.store'), $this->payload())->assertCreated();
        $this->actingAs($officer)->postJson(route('tbm.templates.store'), $this->payload(['lokasi' => 'Basement']))->assertOk();

        $this->assertSame('Basement', TbmTemplate::sole()->data['lokasi']);
    }

    public function test_another_projects_templates_are_neither_listed_nor_used_nor_deleted(): void
    {
        $other = TbmTemplate::create([
            'project_id' => Project::create(['name' => 'Gedung B'])->id,
            'name' => 'Rahasia B',
            'data' => ['lokasi' => 'Lokasi B', 'materi' => ['x'], 'manpower' => []],
        ]);
        $officer = $this->officer(Project::create(['name' => 'Gedung A']));

        $this->actingAs($officer)->get(route('tbm.create', ['template' => $other->id]))
            ->assertOk()
            ->assertDontSee('Rahasia B')
            ->assertDontSee('Lokasi B');
        $this->actingAs($officer)->delete(route('tbm.templates.destroy', $other))->assertNotFound();
        $this->assertModelExists($other);
    }

    public function test_an_officer_deletes_their_projects_template(): void
    {
        $project = Project::create(['name' => 'Gedung A']);
        $template = TbmTemplate::create(['project_id' => $project->id, 'name' => 'T', 'data' => ['materi' => [], 'manpower' => []]]);

        $this->actingAs($this->officer($project))->delete(route('tbm.templates.destroy', $template))
            ->assertRedirect(route('tbm.create'));
        $this->assertModelMissing($template);
    }

    public function test_an_account_without_a_project_cannot_save_and_sees_no_template_panel(): void
    {
        $user = $this->fullAccessMember();

        $this->actingAs($user)->postJson(route('tbm.templates.store'), $this->payload())->assertStatus(422);
        $this->actingAs($user)->get(route('tbm.create'))->assertOk()
            ->assertDontSee('Template TBM')
            ->assertDontSee('Simpan template');
        $this->assertSame(0, TbmTemplate::count());
    }

    public function test_a_template_needs_a_name_and_materi_but_not_the_header(): void
    {
        $officer = $this->officer(Project::create(['name' => 'Gedung A']));

        $this->actingAs($officer)->postJson(route('tbm.templates.store'), $this->payload(['template_name' => '', 'materi' => []]))
            ->assertJsonValidationErrors(['template_name', 'materi']);
        $this->actingAs($officer)->postJson(route('tbm.templates.store'), $this->payload(['lokasi' => '', 'nomor_tbm' => '', 'tanggal' => '']))
            ->assertCreated();
    }

    public function test_templates_follow_the_tbm_checkbox(): void
    {
        $project = Project::create(['name' => 'Gedung A']);
        $user = $this->member([], 'hse');
        $user->update(['project_id' => $project->id]);
        $template = TbmTemplate::create(['project_id' => $project->id, 'name' => 'T', 'data' => []]);

        $this->actingAs($user)->postJson(route('tbm.templates.store'), $this->payload())->assertForbidden();
        $this->actingAs($user)->delete(route('tbm.templates.destroy', $template))->assertForbidden();
    }

    public function test_a_template_keeps_its_own_copy_of_the_reports_logo_and_photos(): void
    {
        Storage::fake('local');
        $project = Project::create(['name' => 'Gedung A']);
        $this->actingAs($this->officer($project));

        $id = $this->post(route('tbm.store'), $this->payload(['partner_logo' => UploadedFile::fake()->image('mitra.png')]), ['Accept' => 'application/json'])
            ->assertCreated()->json('id');
        $tbm = Tbm::findOrFail($id);
        $this->postJson(route('tbm.photos.store', $tbm), ['file' => UploadedFile::fake()->image('depan.jpg'), 'kategori' => 'Tampak Depan'])->assertCreated();

        // Saved from the report's edit page: the report's logo and photo are copied.
        $photosUrl = $this->post(route('tbm.templates.store'), $this->payload(['tbm_id' => $tbm->id]), ['Accept' => 'application/json'])
            ->assertCreated()->json('photos_url');
        $template = TbmTemplate::sole();
        $this->assertSame('TBM-007', $template->data['nomor_tbm']);
        $this->assertSame('image/png', $template->partner_logo_mime);
        $this->assertStringStartsWith("tbm-templates/{$template->id}/", $template->partner_logo_path);
        $this->assertSame('depan.jpg', $template->photos[0]['original_name']);

        // A photo picked on the form but not yet uploaded posts on its own.
        $this->postJson($photosUrl, ['file' => UploadedFile::fake()->image('absen.jpg'), 'kategori' => 'Absensi'])->assertCreated();
        $this->postJson($photosUrl, ['file' => UploadedFile::fake()->image('a.webp'), 'kategori' => 'X'])->assertJsonValidationErrors('file');
        $template->refresh();
        $this->assertSame(['Tampak Depan', 'Absensi'], array_column($template->photos, 'kategori'));

        // The report going does not take the template's copies.
        $this->delete(route('tbm.destroy', $tbm))->assertRedirect(route('tbm.index'));
        Storage::disk('local')->assertExists($template->filePaths());

        $this->get(route('tbm.templates.logo', $template))->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->get(route('tbm.templates.photo', [$template, 1]))->assertOk()->assertHeader('Content-Type', 'image/jpeg');
        $this->get(route('tbm.templates.photo', [$template, 9]))->assertNotFound();

        $this->actingAs($this->officer(Project::create(['name' => 'Gedung B'])));
        $this->get(route('tbm.templates.logo', $template))->assertNotFound();
        $this->get(route('tbm.templates.photo', [$template, 0]))->assertNotFound();
        $this->postJson(route('tbm.templates.photos.store', $template), ['file' => UploadedFile::fake()->image('x.jpg'), 'kategori' => 'X'])->assertNotFound();
    }

    public function test_a_report_started_from_a_template_copies_its_logo_and_photos(): void
    {
        Storage::fake('local');
        $project = Project::create(['name' => 'Gedung A']);
        $this->actingAs($this->officer($project));
        $this->post(route('tbm.templates.store'), $this->payload(['partner_logo' => UploadedFile::fake()->image('mitra.png')]), ['Accept' => 'application/json'])
            ->assertCreated();
        $template = TbmTemplate::sole();
        $this->postJson(route('tbm.templates.photos.store', $template), ['file' => UploadedFile::fake()->image('depan.jpg'), 'kategori' => 'Tampak Depan'])->assertCreated();
        $template->refresh();

        $this->get(route('tbm.create', ['template' => $template->id]))->assertOk()
            ->assertSee('value="TBM-007"', false)
            ->assertSee('name="template_id" value="'.$template->id.'"', false)
            ->assertSee(route('tbm.templates.logo', $template), false)
            ->assertSee('depan.jpg');

        $id = $this->post(route('tbm.store'), $this->payload(['template_id' => $template->id]), ['Accept' => 'application/json'])->assertCreated()->json('id');
        $tbm = Tbm::findOrFail($id);
        $this->assertStringStartsWith("tbm/{$tbm->id}/", $tbm->partner_logo_path);
        Storage::disk('local')->assertExists($tbm->partner_logo_path);

        $this->postJson(route('tbm.photos.store', $tbm), ['template_id' => $template->id, 'template_photo' => 0, 'kategori' => 'Depan'])->assertCreated();
        $this->postJson(route('tbm.photos.store', $tbm), ['template_id' => $template->id, 'template_photo' => 5, 'kategori' => 'X'])->assertNotFound();
        $photo = TbmPhoto::sole();
        $this->assertSame(['depan.jpg', 'Depan'], [$photo->original_name, $photo->kategori]);
        $this->assertStringStartsWith("tbm/{$tbm->id}/", $photo->file_path);
        Storage::disk('local')->assertExists($photo->file_path);

        // Saved again under its own name from that form: fresh copies, old ones gone.
        $this->post(route('tbm.templates.store'), $this->payload([
            'template_id' => $template->id, 'template_photos' => [['index' => 0, 'kategori' => 'Depan']],
        ]), ['Accept' => 'application/json'])->assertOk();
        $saved = $template->fresh();
        $this->assertSame('Depan', $saved->photos[0]['kategori']);
        $this->assertNotNull($saved->partner_logo_path);
        Storage::disk('local')->assertExists($saved->filePaths());
        Storage::disk('local')->assertMissing($template->filePaths());

        // Neither a report nor a photo can reach another project's template.
        $other = TbmTemplate::create(['project_id' => Project::create(['name' => 'Gedung B'])->id, 'name' => 'B', 'data' => [], 'photos' => $saved->photos]);
        $this->postJson(route('tbm.photos.store', $tbm), ['template_id' => $other->id, 'template_photo' => 0, 'kategori' => 'X'])->assertNotFound();

        $this->delete(route('tbm.templates.destroy', $saved))->assertRedirect(route('tbm.create'));
        Storage::disk('local')->assertMissing($saved->filePaths());
    }

    public function test_deleting_a_project_removes_its_templates_files(): void
    {
        Storage::fake('local');
        $project = Project::create(['name' => 'Gedung A']);
        Storage::disk('local')->put('tbm-templates/1/logo.png', 'x');
        $template = TbmTemplate::create(['project_id' => $project->id, 'name' => 'T', 'data' => [], 'partner_logo_path' => 'tbm-templates/1/logo.png']);

        $this->actingAs($this->admin())->delete(route('admin.projects.destroy', $project))->assertRedirect(route('admin.projects.index'));
        Storage::disk('local')->assertMissing('tbm-templates/1/logo.png');
        $this->assertModelMissing($template);
    }
}
