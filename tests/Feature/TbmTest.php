<?php

namespace Tests\Feature;

use App\Models\Form;
use App\Models\Photo;
use App\Models\Project;
use App\Models\Role;
use App\Models\Sop;
use App\Models\Tbm;
use App\Models\TbmPhoto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TbmTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Project::create(['name' => 'Gedung A']);
    }

    /** A department role holding the TBM checkbox and no SOP grants. */
    private function tbmMember(): User
    {
        $user = $this->member([], 'hse');
        $user->role->update(['can_tbm' => true]);

        return $user->fresh();
    }

    private function payload(array $overrides = []): array
    {
        return array_replace([
            'nomor_dokumen' => 'F-COMM-01.03.Rev.0',
            'nomor_tbm' => 'TBM-007',
            'proyek' => 'Gedung A',
            'tanggal' => '2026-11-10',
            'lokasi' => 'Lantai 3',
            'cuaca' => 'Cerah berawan',
            'materi' => ['Penggunaan APD', 'Bekerja di ketinggian'],
            'groups' => [
                ['name' => 'PT Lixicon', 'rows' => [['jabatan' => 'Supervisor', 'jumlah' => 2], ['jabatan' => 'Helper', 'jumlah' => 5]]],
                ['name' => 'Subkon B', 'rows' => [['jabatan' => 'Welder', 'jumlah' => 4]]],
            ],
        ], $overrides);
    }

    private function tbm(array $overrides = []): Tbm
    {
        $data = $this->payload($overrides);
        $data['manpower'] = $data['groups'];
        unset($data['groups']);

        return Tbm::create($data + ['created_by' => User::factory()->create()->id]);
    }

    public function test_only_the_tbm_checkbox_or_full_access_opens_the_screens(): void
    {
        $tbm = $this->tbm();

        foreach ([$this->member(['SOP-COMM-01']), User::factory()->create(['role_id' => null])] as $user) {
            $this->actingAs($user)->get(route('tbm.index'))->assertForbidden();
            $this->get(route('tbm.create'))->assertForbidden();
            $this->post(route('tbm.store'), $this->payload())->assertForbidden();
            $this->get(route('tbm.show', $tbm))->assertForbidden();
            $this->get(route('tbm.edit', $tbm))->assertForbidden();
            $this->get(route('tbm.print', $tbm))->assertForbidden();
            $this->put(route('tbm.update', $tbm), $this->payload())->assertForbidden();
            $this->delete(route('tbm.destroy', $tbm))->assertForbidden();
            $this->get(route('sops.index'))->assertDontSee(route('tbm.index'), false);
        }

        foreach ([$this->admin(), $this->fullAccessMember(), $this->tbmMember()] as $user) {
            $this->actingAs($user)->get(route('tbm.index'))->assertOk()->assertSee('TBM-007');
            $this->get(route('sops.index'))->assertSee(route('tbm.index'), false);
        }

        $this->post('/logout');
        $this->get(route('tbm.index'))->assertRedirect(route('login'));
    }

    public function test_a_report_is_saved_from_json_and_shown_with_computed_totals(): void
    {
        $user = $this->tbmMember();
        $this->actingAs($user)->get(route('tbm.create'))->assertOk()->assertSee('Materi Penyampaian');

        $payload = $this->payload();
        $payload['groups'][0]['rows'][0]['extra'] = 'dropped';
        $response = $this->postJson(route('tbm.store'), $payload)->assertCreated();
        $tbm = Tbm::sole();
        $response->assertJson([
            'id' => $tbm->id,
            'photos_url' => route('tbm.photos.store', $tbm),
            'redirect' => route('tbm.show', $tbm),
        ]);

        $this->assertSame($user->id, $tbm->created_by);
        $this->assertSame(['Penggunaan APD', 'Bekerja di ketinggian'], $tbm->materi);
        $this->assertSame(['jabatan' => 'Supervisor', 'jumlah' => 2], $tbm->manpower[0]['rows'][0]);
        $this->assertSame(11, $tbm->totalManpower());
        $this->assertDatabaseHas('activity_logs', ['subject_type' => 'Tbm', 'action' => 'upload']);

        // Group subtotals 7 and 4, grand total 11.
        $this->get(route('tbm.show', $tbm))->assertOk()
            ->assertSee('Laporan TBM disimpan.')
            ->assertSeeInOrder(['TBM-007', 'Gedung A', 'Lantai 3', 'Cerah berawan', 'Penggunaan APD', 'Bekerja di ketinggian'])
            ->assertSeeInOrder(['PT Lixicon', 'Supervisor', '2', 'Helper', '5', '7', 'Subkon B', 'Welder', '4', 'Total tenaga kerja', '11']);
        // The Excel form's layout: one report sheet, revision read off the document number.
        $this->get(route('tbm.print', $tbm))->assertOk()
            ->assertSeeInOrder(['FORM TOOL BOX MEETING', 'No. Dokumen', 'F-COMM-01.03.Rev.0', 'Revision', '0', 'No. TBM', 'TBM-007', 'Page', '1/1'])
            ->assertSeeInOrder(['REPORT TOOL BOX MEETING', 'Tuesday, 10 November 2026', 'Lantai 3', 'Cerah berawan', 'Toolbox Topic:', '1.', 'Penggunaan APD'])
            ->assertSeeInOrder(['A.', 'PT Lixicon', '7', 'MP', '1.', 'Supervisor', '2', 'B.', 'Subkon B', 'Total Man Power', '11'])
            ->assertSee('No documentation attached.');
    }

    public function test_a_report_needs_its_header_one_materi_and_a_group_with_a_row(): void
    {
        $this->actingAs($this->tbmMember());

        $this->postJson(route('tbm.store'), [])->assertUnprocessable()->assertJsonValidationErrors([
            'nomor_dokumen', 'nomor_tbm', 'proyek', 'tanggal', 'lokasi', 'cuaca', 'materi', 'groups',
        ]);
        $this->postJson(route('tbm.store'), $this->payload([
            'materi' => [''],
            'groups' => [['name' => 'Kosong', 'rows' => []], ['name' => '', 'rows' => [['jabatan' => '', 'jumlah' => 0]]]],
        ]))->assertUnprocessable()->assertJsonValidationErrors([
            'materi.0', 'groups.0.rows', 'groups.1.name', 'groups.1.rows.0.jabatan', 'groups.1.rows.0.jumlah',
        ]);
        $this->assertDatabaseCount('tbms', 0);
    }

    public function test_a_report_is_edited_and_the_list_filters_by_project_and_date(): void
    {
        $this->actingAs($this->tbmMember());
        $tbm = $this->tbm();
        $this->tbm(['nomor_tbm' => 'TBM-OLD', 'proyek' => 'Gedung B', 'tanggal' => '2026-10-01']);

        $this->get(route('tbm.edit', $tbm))->assertOk()->assertSee('Penggunaan APD')->assertSee('name="_method" value="PUT"', false);
        $this->put(route('tbm.update', $tbm), $this->payload([
            'nomor_tbm' => 'TBM-008', 'materi' => ['Housekeeping'],
            'groups' => [['name' => 'Subkon C', 'rows' => [['jabatan' => 'Rigger', 'jumlah' => 3]]]],
        ]))->assertRedirect(route('tbm.show', $tbm));
        $tbm->refresh();
        $this->assertSame('TBM-008', $tbm->nomor_tbm);
        $this->assertSame(['Housekeeping'], $tbm->materi);
        $this->assertSame(3, $tbm->totalManpower());
        $this->assertDatabaseHas('activity_logs', ['subject_type' => 'Tbm', 'action' => 'edit']);

        $this->get(route('tbm.index', ['proyek' => 'Gedung B']))->assertSee('TBM-OLD')->assertDontSee('TBM-008');
        $this->get(route('tbm.index', ['dari' => '2026-11-01']))->assertSee('TBM-008')->assertDontSee('TBM-OLD');
        $this->get(route('tbm.index', ['sampai' => '2026-10-31']))->assertSee('TBM-OLD')->assertDontSee('TBM-008');
    }

    public function test_photos_upload_one_at_a_time_with_a_kategori_and_stay_private(): void
    {
        $tbm = $this->tbm();
        $this->actingAs($this->tbmMember());
        $file = UploadedFile::fake()->image('depan.jpg', 1200, 800);

        $this->postJson(route('tbm.photos.store', $tbm), ['file' => $file, 'kategori' => 'Tampak Depan'])->assertCreated();
        $photo = TbmPhoto::sole();
        $this->assertSame('Tampak Depan', $photo->kategori);
        Storage::disk('local')->assertExists([$photo->file_path, $photo->thumbnail_path]);
        $this->assertDatabaseCount('photos', 0);

        $this->postJson(route('tbm.photos.store', $tbm), ['file' => UploadedFile::fake()->image('a.png')])
            ->assertJsonValidationErrors('kategori');
        $this->postJson(route('tbm.photos.store', $tbm), ['file' => UploadedFile::fake()->image('a.webp'), 'kategori' => 'X'])
            ->assertJsonValidationErrors('file');
        $this->postJson(route('tbm.photos.store', $tbm), ['file' => UploadedFile::fake()->image('a.jpg')->size(51201), 'kategori' => 'X'])
            ->assertJsonValidationErrors('file');
        $this->assertDatabaseCount('tbm_photos', 1);

        $this->get(route('tbm.photos.view', $photo))->assertOk()->assertHeader('Content-Type', 'image/jpeg')->assertStreamedContent($file->getContent());
        $this->get(route('tbm.photos.thumbnail', $photo))->assertOk()->assertHeader('Content-Type', 'image/jpeg');
        $this->get(route('tbm.photos.download', $photo))->assertDownload('depan.jpg');
        $this->get(route('tbm.show', $tbm))->assertSee('Tampak Depan')->assertSee(route('tbm.photos.thumbnail', $photo), false);
        $this->get(route('tbm.create'))->assertSee('Tampak Depan');
        $this->get(route('tbm.print', $tbm))->assertSeeInOrder(['1/2', '2/2', 'Documentation Report', 'DOKUMENTASI', 'KETERANGAN', route('tbm.photos.view', $photo), 'Tampak Depan']);

        $this->put(route('tbm.photos.update', $photo), ['kategori' => 'Absensi'])->assertRedirect(route('tbm.edit', $tbm));
        $this->assertSame('Absensi', $photo->fresh()->kategori);

        $this->actingAs($this->member())->get(route('tbm.photos.view', $photo))->assertForbidden();
        $this->post(route('tbm.photos.store', $tbm), [])->assertForbidden();
        $this->put(route('tbm.photos.update', $photo), ['kategori' => 'Y'])->assertForbidden();
        $this->delete(route('tbm.photos.destroy', $photo))->assertForbidden();
        $this->get(route('tbm.photos.thumbnail', $photo))->assertForbidden();
        $this->get(route('tbm.photos.download', $photo))->assertForbidden();
    }

    public function test_the_saved_flash_survives_the_photo_posts_and_lands_on_the_report(): void
    {
        $this->actingAs($this->tbmMember());
        $tbm = Tbm::find($this->postJson(route('tbm.store'), $this->payload())->json('id'));
        $this->postJson(route('tbm.photos.store', $tbm), ['file' => UploadedFile::fake()->image('a.jpg'), 'kategori' => 'Absensi'])->assertCreated();
        $this->postJson(route('tbm.photos.store', $tbm), ['file' => UploadedFile::fake()->image('b.jpg'), 'kategori' => 'Absensi'])->assertCreated();

        $this->get(route('tbm.show', $tbm))->assertSee('Laporan TBM disimpan.');
        $this->get(route('tbm.show', $tbm))->assertDontSee('Laporan TBM disimpan.');
    }

    /** Nama Proyek offers the projects table, the account's own selected (2026-12-11). */
    public function test_nama_proyek_is_chosen_from_the_projects_table(): void
    {
        $site = Project::create(['name' => 'Gedung C']);
        Photo::factory()->create(['proyek' => 'Proyek Galeri']);
        $member = $this->tbmMember();
        $member->update(['project_id' => $site->id]);

        $this->actingAs($member)->get(route('tbm.create'))
            ->assertSee('<option value="Gedung A"', false)
            ->assertSee('<option value="Gedung C" selected', false)
            ->assertDontSee('Proyek Galeri');

        $this->postJson(route('tbm.store'), $this->payload(['proyek' => 'Bukan Proyek']))
            ->assertJsonValidationErrors('proyek');
        $this->postJson(route('tbm.store'), $this->payload(['proyek' => 'Gedung C']))->assertCreated();
    }

    /** A report filed under a name no longer in the table still saves unchanged, and only unchanged. */
    public function test_an_edit_may_keep_a_proyek_outside_the_projects_table(): void
    {
        $this->actingAs($this->tbmMember());
        $tbm = $this->tbm(['proyek' => 'Proyek Lama']);

        $this->get(route('tbm.edit', $tbm))->assertSee('<option value="Proyek Lama" selected', false);
        $this->putJson(route('tbm.update', $tbm), $this->payload(['proyek' => 'Proyek Lama']))->assertOk();
        $this->putJson(route('tbm.update', $tbm), $this->payload(['proyek' => 'Proyek Lain']))->assertJsonValidationErrors('proyek');
    }

    public function test_another_companys_logo_is_optional_private_and_fills_the_print_header(): void
    {
        $this->actingAs($this->tbmMember());
        $tbm = Tbm::find($this->postJson(route('tbm.store'), $this->payload())->assertCreated()->json('id'));
        $this->assertNull($tbm->partner_logo_path);
        $this->get(route('tbm.logo', $tbm))->assertNotFound();
        $this->get(route('tbm.print', $tbm))->assertDontSee(route('tbm.logo', $tbm), false);

        $first = UploadedFile::fake()->image('klien.png', 400, 200);
        $this->post(route('tbm.update', $tbm), $this->payload() + ['_method' => 'PUT', 'partner_logo' => $first], ['Accept' => 'application/json'])->assertOk();
        $path = $tbm->fresh()->partner_logo_path;
        Storage::disk('local')->assertExists($path);
        $this->get(route('tbm.logo', $tbm))->assertOk()->assertHeader('Content-Type', 'image/png')->assertStreamedContent($first->getContent());
        $this->get(route('tbm.print', $tbm))->assertSee(route('tbm.logo', $tbm), false);
        $this->get(route('tbm.show', $tbm))->assertSee(route('tbm.logo', $tbm), false);
        $this->get(route('tbm.edit', $tbm))->assertSee(route('tbm.logo', $tbm), false)->assertSee('name="remove_partner_logo"', false);

        // A save without a file keeps it; a new file replaces it; the checkbox removes it.
        $this->putJson(route('tbm.update', $tbm), $this->payload())->assertOk();
        $this->assertSame($path, $tbm->fresh()->partner_logo_path);
        $this->post(route('tbm.update', $tbm), $this->payload() + ['_method' => 'PUT', 'partner_logo' => UploadedFile::fake()->image('baru.jpg')], ['Accept' => 'application/json'])->assertOk();
        Storage::disk('local')->assertMissing($path);
        $path = $tbm->fresh()->partner_logo_path;
        $this->putJson(route('tbm.update', $tbm), $this->payload() + ['remove_partner_logo' => '1'])->assertOk();
        Storage::disk('local')->assertMissing($path);
        $this->assertNull($tbm->fresh()->partner_logo_path);

        $this->postJson(route('tbm.store'), $this->payload() + ['partner_logo' => UploadedFile::fake()->image('a.webp')])->assertJsonValidationErrors('partner_logo');

        $this->post(route('tbm.update', $tbm), $this->payload() + ['_method' => 'PUT', 'partner_logo' => UploadedFile::fake()->image('c.png')], ['Accept' => 'application/json']);
        $path = $tbm->fresh()->partner_logo_path;
        $this->actingAs($this->member())->get(route('tbm.logo', $tbm))->assertForbidden();
        $this->actingAs($this->tbmMember())->delete(route('tbm.destroy', $tbm));
        Storage::disk('local')->assertMissing($path);
    }

    public function test_deleting_a_photo_or_a_report_removes_files_and_rows(): void
    {
        $tbm = $this->tbm();
        $this->actingAs($this->tbmMember());
        foreach (['a.jpg', 'b.png'] as $name) {
            $this->postJson(route('tbm.photos.store', $tbm), ['file' => UploadedFile::fake()->image($name), 'kategori' => 'Absensi'])->assertCreated();
        }
        [$first, $second] = TbmPhoto::orderBy('id')->get();

        $this->delete(route('tbm.photos.destroy', $first))->assertRedirect(route('tbm.edit', $tbm));
        Storage::disk('local')->assertMissing($first->file_path);
        $this->assertModelMissing($first);

        $this->delete(route('tbm.destroy', $tbm))->assertRedirect(route('tbm.index'));
        Storage::disk('local')->assertMissing([$second->file_path, $second->thumbnail_path]);
        $this->assertDatabaseCount('tbms', 0);
        $this->assertDatabaseCount('tbm_photos', 0);
    }

    public function test_the_role_editor_sets_the_tbm_checkbox_apart_from_sop_grants(): void
    {
        $user = $this->member(['SOP-COMM-01']);
        $role = $user->role;
        $this->actingAs($this->admin());

        $this->get(route('admin.roles.edit', $role))->assertOk()->assertSee('name="can_tbm"', false);
        $this->put(route('admin.roles.update', $role), ['sop_codes' => ['SOP-COMM-01'], 'can_tbm' => '1'])->assertRedirect(route('admin.roles.index'));
        $this->assertTrue($role->fresh()->can_tbm);
        $this->assertSame(['SOP-COMM-01'], $role->fresh()->sopCodes());
        $this->actingAs($user->fresh())->get(route('tbm.index'))->assertOk();

        $this->actingAs($this->admin())->put(route('admin.roles.update', $role), ['sop_codes' => ['SOP-COMM-01']]);
        $this->assertFalse($role->fresh()->can_tbm);
        $this->get(route('admin.roles.index'))->assertOk()->assertSee('TBM');
    }
}
