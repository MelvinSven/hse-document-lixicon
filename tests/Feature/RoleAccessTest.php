<?php

namespace Tests\Feature;

use App\Models\Form;
use App\Models\Record;
use App\Models\Role;
use App\Models\RoleSopAccess;
use App\Models\Sop;
use App\Models\SopDocument;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * The access rules from PRs/user-roles.md. Every case here is a gate the server
 * enforces — hiding a link is not tested, because hiding a link is not a rule.
 */
class RoleAccessTest extends TestCase
{
    use RefreshDatabase;

    private Sop $hse;

    private Sop $finance;

    private User $financeUser;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->hse = Sop::create(['sop_code' => 'SOP-HSE-01', 'current_revision' => 'Rev.0', 'sop_name' => 'Emergency Preparedness']);
        $this->finance = Sop::create(['sop_code' => 'SOP-ABMS-01', 'current_revision' => 'Rev.0', 'sop_name' => 'Due Diligence']);

        $this->financeUser = $this->userForRole('Finance', 'finance', ['SOP-ABMS-01']);
        $this->admin = $this->userForRole('Admin', 'admin', [], isAdmin: true);
    }

    private function userForRole(string $name, string $slug, array $codes, bool $isAdmin = false): User
    {
        // updateOrCreate, not create: the add_role_id migration already inserts
        // an Admin role so the pre-existing account is not locked out.
        $role = Role::updateOrCreate(
            ['slug' => $slug],
            ['name' => $name, 'is_admin' => $isAdmin, 'has_full_access' => $isAdmin]
        );

        foreach ($codes as $code) {
            $role->sopAccess()->create(['sop_code' => $code]);
        }

        return User::factory()->create(['role_id' => $role->id]);
    }

    private function formUnder(Sop $sop, string $code = 'F-01.01'): Form
    {
        return $sop->forms()->create([
            'form_code' => $code,
            'form_name' => 'Some Form',
            'current_revision' => 'Rev.0',
        ]);
    }

    private function recordUnder(Form $form): Record
    {
        return $form->records()->create([
            'title' => 'Scanned sheet',
            'record_date' => '2026-01-01',
            'template_revision' => 'Rev.0',
            'file_path' => 'records/x.pdf',
            'original_filename' => 'x.pdf',
            'file_size' => 1024,
            'mime_type' => 'application/pdf',
        ]);
    }

    public function test_master_list_shows_only_granted_sops(): void
    {
        $this->actingAs($this->financeUser)
            ->get(route('sops.index'))
            ->assertOk()
            ->assertSee('Due Diligence')
            ->assertDontSee('Emergency Preparedness');
    }

    public function test_admin_sees_every_sop(): void
    {
        $this->actingAs($this->admin)
            ->get(route('sops.index'))
            ->assertOk()
            ->assertSee('Due Diligence')
            ->assertSee('Emergency Preparedness');
    }

    public function test_user_without_a_role_reaches_nothing(): void
    {
        $orphan = User::factory()->create(['role_id' => null]);

        $this->actingAs($orphan)
            ->get(route('sops.index'))
            ->assertOk()
            ->assertDontSee('Due Diligence');

        $this->actingAs($orphan)->get(route('sops.show', $this->finance))->assertForbidden();
    }

    public function test_out_of_scope_sop_is_forbidden_by_direct_url(): void
    {
        $this->actingAs($this->financeUser)->get(route('sops.show', $this->hse))->assertForbidden();
        $this->actingAs($this->financeUser)->get(route('sops.edit', $this->hse))->assertForbidden();
        $this->actingAs($this->financeUser)->delete(route('sops.destroy', $this->hse))->assertForbidden();

        $this->actingAs($this->financeUser)
            ->put(route('sops.update', $this->hse), [
                'sop_code' => 'SOP-HSE-01',
                'current_revision' => 'Rev.0',
                'sop_name' => 'Renamed',
            ])
            ->assertForbidden();
    }

    public function test_out_of_scope_form_and_record_are_forbidden(): void
    {
        $form = $this->formUnder($this->hse);
        $record = $this->recordUnder($form);

        $this->actingAs($this->financeUser)->get(route('forms.show', $form))->assertForbidden();
        $this->actingAs($this->financeUser)->get(route('forms.edit', $form))->assertForbidden();
        $this->actingAs($this->financeUser)->get(route('records.edit', $record))->assertForbidden();
        $this->actingAs($this->financeUser)->delete(route('records.destroy', $record))->assertForbidden();
    }

    /** Streaming routes are reachable by direct URL and need their own gate. */
    public function test_out_of_scope_record_file_cannot_be_streamed(): void
    {
        $record = $this->recordUnder($this->formUnder($this->hse));

        $this->actingAs($this->financeUser)->get(route('records.view', $record))->assertForbidden();
        $this->actingAs($this->financeUser)->get(route('records.download', $record))->assertForbidden();
    }

    public function test_upload_to_a_form_outside_the_grant_is_forbidden(): void
    {
        Storage::fake('local');
        $form = $this->formUnder($this->hse);

        $this->actingAs($this->financeUser)
            ->post(route('records.store', $form), [
                'file' => UploadedFile::fake()->create('scan.pdf', 100, 'application/pdf'),
                'title' => 'Sneaked in',
                'record_date' => '2026-01-01',
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('records', 0);
    }

    public function test_upload_within_the_grant_succeeds(): void
    {
        Storage::fake('local');
        $form = $this->formUnder($this->finance, 'F-ABMS-01.01');

        $this->actingAs($this->financeUser)
            ->post(route('records.store', $form), [
                'file' => UploadedFile::fake()->create('scan.pdf', 100, 'application/pdf'),
                'title' => 'Due diligence report',
                'record_date' => '2026-01-01',
            ])
            ->assertCreated();

        $this->assertDatabaseHas('records', ['title' => 'Due diligence report']);
    }

    /**
     * Records are listed on the form that holds them, so the form gate is the
     * only thing standing between a role and someone else's scans. The blocked
     * half is test_out_of_scope_form_and_record_are_forbidden; this is the half
     * that has to still work.
     */
    public function test_a_granted_form_lists_its_records(): void
    {
        $form = $this->formUnder($this->finance, 'F-ABMS-01.01');
        $this->recordUnder($form)->update(['title' => 'ABMS screening sheet']);

        $this->actingAs($this->financeUser)
            ->get(route('forms.show', $form))
            ->assertOk()
            ->assertSee('ABMS screening sheet');
    }

    /**
     * ?form= is a hint, not a grant. An id outside the role opens the upload
     * screen with the pickers empty rather than refusing to open it — and never
     * names the SOP the form sits under.
     */
    public function test_the_upload_screen_ignores_a_form_outside_the_grant(): void
    {
        $form = $this->formUnder($this->hse, 'F-HSE-01.01');

        $response = $this->actingAs($this->financeUser)
            ->get(route('records.index', ['form' => $form->id]))
            ->assertOk();

        $this->assertNull($response->viewData('preselect'));
    }

    /** The OR branches in the search query must sit inside the scope, not beside it. */
    public function test_search_does_not_leak_records_from_other_departments(): void
    {
        $this->recordUnder($this->formUnder($this->hse, 'F-HSE-01.01'))->update(['title' => 'Confidential incident']);

        $this->actingAs($this->financeUser)
            ->get(route('search', ['q' => 'Confidential']))
            ->assertOk()
            ->assertDontSee('Confidential incident');

        $this->actingAs($this->admin)
            ->get(route('search', ['q' => 'Confidential']))
            ->assertOk()
            ->assertSee('Confidential incident');
    }

    public function test_activity_log_is_admin_only(): void
    {
        $this->actingAs($this->financeUser)->get(route('activity'))->assertForbidden();
        $this->actingAs($this->admin)->get(route('activity'))->assertOk();
    }

    public function test_admin_screens_are_admin_only(): void
    {
        $this->actingAs($this->financeUser)->get(route('admin.users.index'))->assertForbidden();
        $this->actingAs($this->financeUser)->get(route('admin.roles.index'))->assertForbidden();

        $this->actingAs($this->admin)->get(route('admin.users.index'))->assertOk();
        $this->actingAs($this->admin)->get(route('admin.roles.index'))->assertOk();
    }

    /**
     * PRs/user-roles.md line 15: a department adds to the master list. The code
     * it files is new to the archive, so the auto-grant that follows hands it
     * back nothing it did not just write.
     */
    public function test_a_role_may_add_an_sop_and_is_granted_it(): void
    {
        $this->actingAs($this->financeUser)->get(route('sops.create'))->assertOk();

        $this->actingAs($this->financeUser)
            ->post(route('sops.store'), [
                'sop_code' => 'SOP-NEW-01',
                'current_revision' => 'Rev.0',
                'sop_name' => 'Something New',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('sops', ['sop_code' => 'SOP-NEW-01']);

        // Without the grant it would have filed a document it cannot open.
        $this->assertDatabaseHas('role_sop_access', [
            'role_id' => $this->financeUser->role_id,
            'sop_code' => 'SOP-NEW-01',
        ]);

        $this->actingAs($this->financeUser)
            ->get(route('sops.show', Sop::where('sop_code', 'SOP-NEW-01')->sole()))
            ->assertOk();
    }

    /**
     * The code-namespace guard, and the whole reason the auto-grant above is not
     * an escalation: SOP-HSE-01 already exists at Rev.0 and Finance cannot reach
     * it, so Finance cannot file Rev.9 of it, collect the grant on the code, and
     * walk into the real HSE document. See SPEC.md §11.
     */
    public function test_a_role_cannot_file_an_sop_under_a_code_it_does_not_hold(): void
    {
        $this->actingAs($this->financeUser)
            ->post(route('sops.store'), [
                'sop_code' => 'SOP-HSE-01',
                'current_revision' => 'Rev.9',
                'sop_name' => 'Not Really Emergency Preparedness',
            ])
            ->assertSessionHasErrors('sop_code');

        $this->assertDatabaseMissing('sops', ['current_revision' => 'Rev.9']);
        $this->assertDatabaseMissing('role_sop_access', [
            'role_id' => $this->financeUser->role_id,
            'sop_code' => 'SOP-HSE-01',
        ]);

        $this->actingAs($this->financeUser)->get(route('sops.show', $this->hse))->assertForbidden();
    }

    /** A code the role already holds is its own document, reissued. */
    public function test_a_role_may_reissue_an_sop_it_holds_at_a_new_revision(): void
    {
        $this->actingAs($this->financeUser)
            ->post(route('sops.store'), [
                'sop_code' => 'SOP-ABMS-01',
                'current_revision' => 'Rev.1',
                'sop_name' => 'Due Diligence',
            ])
            ->assertRedirect();

        $this->assertSame(2, Sop::where('sop_code', 'SOP-ABMS-01')->count());
    }

    /** A nullable role_id fails closed here as it does everywhere else. */
    public function test_a_user_without_a_role_cannot_add_an_sop(): void
    {
        $stray = User::factory()->create(['role_id' => null]);

        $this->actingAs($stray)->get(route('sops.create'))->assertForbidden();

        $this->actingAs($stray)
            ->post(route('sops.store'), [
                'sop_code' => 'SOP-STRAY-01',
                'current_revision' => 'Rev.0',
                'sop_name' => 'Filed By Nobody',
            ])
            ->assertForbidden();

        $this->assertDatabaseMissing('sops', ['sop_code' => 'SOP-STRAY-01']);
    }

    /**
     * A full-access role reaches every code by bypass, so granting it one would
     * only put its name in the Kategori column, which reports grants.
     */
    public function test_an_sop_filed_by_a_full_access_role_is_not_granted(): void
    {
        $this->actingAs($this->admin)
            ->post(route('sops.store'), [
                'sop_code' => 'SOP-ADM-01',
                'current_revision' => 'Rev.0',
                'sop_name' => 'Filed By The Admin',
            ])
            ->assertRedirect();

        $this->assertDatabaseMissing('role_sop_access', ['sop_code' => 'SOP-ADM-01']);
    }

    /** Every other 403 case is out of scope. This one is inside the grant. */
    public function test_a_role_cannot_edit_or_delete_an_sop_it_can_reach(): void
    {
        $this->actingAs($this->financeUser)->get(route('sops.show', $this->finance))->assertOk();

        $this->actingAs($this->financeUser)->get(route('sops.edit', $this->finance))->assertForbidden();

        $this->actingAs($this->financeUser)
            ->put(route('sops.update', $this->finance), [
                'sop_code' => 'SOP-ABMS-01',
                'current_revision' => 'Rev.0',
                'sop_name' => 'Renamed By A Department',
            ])
            ->assertForbidden();

        $this->actingAs($this->financeUser)->delete(route('sops.destroy', $this->finance))->assertForbidden();

        $this->assertSame('Due Diligence', $this->finance->fresh()->sop_name);
    }

    public function test_a_role_is_offered_add_but_not_edit_or_delete(): void
    {
        // Asserted on the buttons' labels, not on route('sops.destroy'): that
        // URL is identical to sops.show and only the verb tells them apart.
        $edit = 'Ubah '.$this->finance->codeWithRevision();
        $delete = 'Hapus '.$this->finance->codeWithRevision();

        // The column itself stays for everyone since 2026-09-01 — it carries
        // Lihat for the SOP's own page, which every row on this list offers.
        // What a department does not get is the two controls that change the
        // row.
        $view = 'Lihat '.$this->finance->codeWithRevision();

        $this->actingAs($this->financeUser)->get(route('sops.index'))->assertOk()
            ->assertSee(route('sops.create'), false)
            ->assertSee($view)
            ->assertDontSee($edit)
            ->assertDontSee($delete)
            ->assertSee('<th class="px-3 py-2">Aksi</th>', false);

        $this->actingAs($this->admin)->get(route('sops.index'))->assertOk()
            ->assertSee(route('sops.create'), false)
            ->assertSee($view)
            ->assertSee($edit)
            ->assertSee($delete)
            ->assertSee('<th class="px-3 py-2">Aksi</th>', false);
    }

    /**
     * Header and cells are driven by one flag, so the counts cannot drift.
     *
     * The SOP table is picked out by its first header rather than by position:
     * the finder above it renders a table of its own as soon as any form
     * exists, and "the first thead on the page" would then measure that one.
     */
    public function test_the_sop_table_keeps_matching_column_counts(): void
    {
        $this->formUnder($this->finance, 'F-ABMS-01.01');

        // Six for a department, seven for the Admin. Kategori is the only
        // column that comes and goes now — it is the Admin's view of the grant
        // matrix. Dokumen SOP and Aksi are in both counts: the first offers
        // the download to every role that can see the row (2026-08-27), and
        // the second offers Lihat for the row itself (2026-09-01).
        foreach ([[$this->financeUser, 6], [$this->admin, 7]] as [$user, $expected]) {
            $this->assertSopTableColumns($user, $expected);
        }
    }

    /**
     * Aksi was an editors-only column until 2026-08-28, then a column a
     * department gained by having a document to open, and since 2026-09-01 it
     * is simply always there — Lihat for the SOP's own page is on every row.
     * So a document changes nothing about the shape of the table.
     */
    public function test_a_document_does_not_change_the_column_count(): void
    {
        $this->formUnder($this->finance, 'F-ABMS-01.01');

        SopDocument::factory()->for($this->finance, 'sop')->create();

        $this->assertSopTableColumns($this->financeUser, 6);
        $this->assertSopTableColumns($this->admin, 7);
    }

    /**
     * The header row and the first body row of the master list's SOP table,
     * counted together: let them fall out of step and the table renders with
     * mismatched column counts, which is the bug this guards.
     */
    private function assertSopTableColumns(User $user, int $expected): void
    {
        $html = $this->actingAs($user)->get(route('sops.index'))->getContent();

        // The finder renders its own table above this one, so the SOP table is
        // picked out by the header only it carries rather than by position.
        $table = collect(preg_split('/(?=<table)/', $html))
            ->first(fn (string $chunk) => str_contains($chunk, 'Kode SOP</th>'));

        $this->assertNotNull($table, 'the SOP table did not render');

        preg_match('/<thead.*?<tr[^>]*>(.*?)<\/tr>/s', $table, $head);
        preg_match('/<tbody>\s*<tr[^>]*>(.*?)<\/tr>/s', $table, $body);

        $this->assertSame($expected, substr_count($head[1], '<th'), 'header cells');
        $this->assertSame($expected, substr_count($body[1], '<td'), 'body cells');
    }

    public function test_a_role_is_not_offered_the_edit_sop_button_on_the_sop_page(): void
    {
        $this->actingAs($this->financeUser)->get(route('sops.show', $this->finance))->assertOk()
            ->assertDontSee(route('sops.edit', $this->finance), false)
            // Adding a form is untouched by the SOP restriction.
            ->assertSee(route('forms.create', $this->finance), false);

        $this->actingAs($this->admin)->get(route('sops.show', $this->finance))->assertOk()
            ->assertSee(route('sops.edit', $this->finance), false);
    }

    /** Adding a form to a granted SOP is untouched by the SOP restriction. */
    public function test_a_role_may_still_add_a_form_to_a_granted_sop(): void
    {
        $this->actingAs($this->financeUser)->get(route('forms.create', $this->finance))->assertOk();

        $this->actingAs($this->financeUser)
            ->post(route('forms.store', $this->finance), [
                'form_code' => 'F-ABMS-01.09',
                'form_name' => 'A New Checklist',
                'current_revision' => 'Rev.0',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('forms', ['form_code' => 'F-ABMS-01.09']);
    }

    public function test_renaming_an_sop_carries_its_grants_across(): void
    {
        $this->actingAs($this->admin)
            ->put(route('sops.update', $this->finance), [
                'sop_code' => 'SOP-ABMS-99',
                'current_revision' => 'Rev.0',
                'sop_name' => 'Due Diligence',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('role_sop_access', [
            'role_id' => $this->financeUser->role_id,
            'sop_code' => 'SOP-ABMS-99',
        ]);

        // The old code no longer names any SOP, so the stale grant goes.
        $this->assertDatabaseMissing('role_sop_access', [
            'role_id' => $this->financeUser->role_id,
            'sop_code' => 'SOP-ABMS-01',
        ]);

        $this->actingAs($this->financeUser)->get(route('sops.show', $this->finance->fresh()))->assertOk();
    }

    /** A grant covers a family. Renaming one revision must not revoke the other. */
    public function test_renaming_one_revision_keeps_the_grant_for_the_revision_left_behind(): void
    {
        $older = Sop::create(['sop_code' => 'SOP-ABMS-01', 'current_revision' => 'Rev.1', 'sop_name' => 'Due Diligence']);

        $this->actingAs($this->admin)
            ->put(route('sops.update', $older), [
                'sop_code' => 'SOP-ABMS-77',
                'current_revision' => 'Rev.1',
                'sop_name' => 'Due Diligence',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('role_sop_access', ['sop_code' => 'SOP-ABMS-01']);
        $this->assertDatabaseHas('role_sop_access', ['sop_code' => 'SOP-ABMS-77']);

        $this->actingAs($this->financeUser)->get(route('sops.show', $this->finance))->assertOk();
    }

    public function test_admin_can_redefine_a_roles_access(): void
    {
        $role = $this->financeUser->role;

        $this->actingAs($this->admin)
            ->put(route('admin.roles.update', $role), ['sop_codes' => ['SOP-HSE-01']])
            ->assertRedirect();

        $this->assertSame(['SOP-HSE-01'], RoleSopAccess::where('role_id', $role->id)->pluck('sop_code')->all());

        $this->actingAs($this->financeUser->fresh())->get(route('sops.show', $this->hse))->assertOk();
        $this->actingAs($this->financeUser->fresh())->get(route('sops.show', $this->finance))->assertForbidden();
    }

    public function test_admin_access_cannot_be_narrowed(): void
    {
        $adminRole = $this->admin->role;

        $this->actingAs($this->admin)
            ->put(route('admin.roles.update', $adminRole), ['sop_codes' => []])
            ->assertSessionHasErrors('role');

        $this->actingAs($this->admin)->get(route('sops.show', $this->hse))->assertOk();
    }

    public function test_the_last_admin_cannot_be_demoted(): void
    {
        $financeRole = $this->financeUser->role;

        $this->actingAs($this->admin)
            ->put(route('admin.users.update', $this->admin), [
                'name' => $this->admin->name,
                'username' => $this->admin->username,
                'role_id' => $financeRole->id,
            ])
            ->assertSessionHasErrors('role_id');

        $this->assertTrue($this->admin->fresh()->isAdmin());
    }
}
