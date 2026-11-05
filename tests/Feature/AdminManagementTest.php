<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\RoleSopAccess;
use App\Models\Sop;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Accounts and the grant matrix. Only an Admin reaches any of this; RoleAccessTest
 * covers that gate, so this suite is about the behaviour behind it.
 */
class AdminManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = $this->admin();
    }

    // ---- users ----------------------------------------------------------

    public function test_the_user_list_shows_every_account_and_its_role(): void
    {
        $member = $this->member([], 'finance');

        $this->actingAs($this->admin)
            ->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee($member->username)
            ->assertSee('Finance');
    }

    /**
     * The Nama column came out on 2026-08-27: accounts are departmental, so the
     * name is the department's and Peran already says which. The field itself
     * stays — it is what an upload and a log entry are attributed to.
     */
    public function test_the_user_list_has_no_name_column(): void
    {
        $member = $this->member([], 'finance');
        $member->update(['name' => 'Nama Yang Tidak Ditampilkan']);

        $this->actingAs($this->admin)
            ->get(route('admin.users.index'))
            ->assertOk()
            ->assertDontSee('<th class="px-3 py-2">Nama</th>', false)
            ->assertDontSee('Nama Yang Tidak Ditampilkan')
            ->assertSee('Nama Pengguna')
            ->assertSee($member->username);
    }

    public function test_an_account_with_no_role_is_flagged(): void
    {
        User::factory()->create(['role_id' => null, 'name' => 'Orphan']);

        $this->actingAs($this->admin)
            ->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee('Tanpa peran: akun ini tidak dapat mengakses apa pun.');
    }

    public function test_a_user_can_be_created(): void
    {
        $role = Role::factory()->create(['name' => 'Finance', 'slug' => 'finance']);

        $this->actingAs($this->admin)
            ->post(route('admin.users.store'), [
                'name' => 'Finance',
                'username' => 'finance',
                'role_id' => $role->id,
                'password' => 'lixicon2026',
            ])
            ->assertRedirect(route('admin.users.index'));

        $created = User::where('username', 'finance')->firstOrFail();

        $this->assertSame($role->id, $created->role_id);
        $this->assertTrue(Hash::check('lixicon2026', $created->password));
    }

    public function test_creating_a_user_requires_a_password(): void
    {
        $role = Role::factory()->create();

        $this->actingAs($this->admin)
            ->post(route('admin.users.store'), [
                'name' => 'No Password',
                'username' => 'nopass',
                'role_id' => $role->id,
            ])
            ->assertSessionHasErrors('password');
    }

    public function test_a_short_password_is_refused(): void
    {
        $role = Role::factory()->create();

        $this->actingAs($this->admin)
            ->post(route('admin.users.store'), [
                'name' => 'Short',
                'username' => 'short',
                'role_id' => $role->id,
                'password' => 'abc',
            ])
            ->assertSessionHasErrors('password');
    }

    public function test_a_duplicate_username_is_refused(): void
    {
        $role = Role::factory()->create();

        $this->actingAs($this->admin)
            ->post(route('admin.users.store'), [
                'name' => 'Clash',
                'username' => $this->admin->username,
                'role_id' => $role->id,
                'password' => 'lixicon2026',
            ])
            ->assertSessionHasErrors('username');
    }

    public function test_an_unknown_role_is_refused(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.users.store'), [
                'name' => 'Ghost Role',
                'username' => 'ghost',
                'role_id' => 9999,
                'password' => 'lixicon2026',
            ])
            ->assertSessionHasErrors('role_id');
    }

    /** An admin editing somebody's role should not have to reset their password. */
    public function test_a_blank_password_on_edit_keeps_the_existing_one(): void
    {
        $member = $this->member([], 'finance');
        $before = $member->password;
        $other = Role::factory()->create(['name' => 'HSE', 'slug' => 'hse']);

        $this->actingAs($this->admin)
            ->put(route('admin.users.update', $member), [
                'name' => 'Renamed',
                'username' => $member->username,
                'role_id' => $other->id,
                'password' => '',
            ])
            ->assertRedirect(route('admin.users.index'));

        $fresh = $member->fresh();

        $this->assertSame($before, $fresh->password);
        $this->assertSame('Renamed', $fresh->name);
        $this->assertSame($other->id, $fresh->role_id);
    }

    public function test_a_supplied_password_on_edit_replaces_the_old_one(): void
    {
        $member = $this->member([], 'finance');

        $this->actingAs($this->admin)->put(route('admin.users.update', $member), [
            'name' => $member->name,
            'username' => $member->username,
            'role_id' => $member->role_id,
            'password' => 'a-brand-new-password',
        ])->assertRedirect();

        $this->assertTrue(Hash::check('a-brand-new-password', $member->fresh()->password));
    }

    public function test_a_user_can_be_deleted(): void
    {
        $member = $this->member([], 'finance');

        $this->actingAs($this->admin)
            ->delete(route('admin.users.destroy', $member))
            ->assertRedirect(route('admin.users.index'));

        $this->assertDatabaseMissing('users', ['id' => $member->id]);
    }

    public function test_an_admin_cannot_delete_their_own_account(): void
    {
        $this->actingAs($this->admin)
            ->delete(route('admin.users.destroy', $this->admin))
            ->assertSessionHasErrors('user');

        $this->assertDatabaseHas('users', ['id' => $this->admin->id]);
    }

    /**
     * Nothing grants admin except an admin. Removing the last one leaves an
     * archive nobody can administer.
     */
    public function test_the_last_admin_cannot_be_deleted(): void
    {
        $second = $this->admin();

        $this->actingAs($second)
            ->delete(route('admin.users.destroy', $this->admin))
            ->assertRedirect();
        $this->assertDatabaseMissing('users', ['id' => $this->admin->id]);

        // $second is now the only admin left, and cannot remove itself either.
        $this->actingAs($second)
            ->delete(route('admin.users.destroy', $second))
            ->assertSessionHasErrors('user');
    }

    public function test_the_user_create_and_edit_screens_render(): void
    {
        $member = $this->member([], 'finance');

        $this->actingAs($this->admin)->get(route('admin.users.create'))->assertOk()->assertSee('Tambah pengguna');
        $this->actingAs($this->admin)->get(route('admin.users.edit', $member))->assertOk()->assertSee($member->username);
    }

    // ---- roles ----------------------------------------------------------

    public function test_the_role_list_counts_grants_and_users(): void
    {
        $this->member(['SOP-ABMS-01', 'SOP-ABMS-02'], 'finance');

        $this->actingAs($this->admin)
            ->get(route('admin.roles.index'))
            ->assertOk()
            ->assertSee('Finance')
            ->assertSee('Akses penuh');
    }

    public function test_the_role_editor_offers_one_row_per_sop_code(): void
    {
        Sop::factory()->create(['sop_code' => 'SOP-ABMS-01', 'current_revision' => 'Rev.0']);
        Sop::factory()->create(['sop_code' => 'SOP-ABMS-01', 'current_revision' => 'Rev.1']);
        Sop::factory()->create(['sop_code' => 'SOP-HSE-01', 'current_revision' => 'Rev.0']);

        $member = $this->member(['SOP-ABMS-01'], 'finance');

        $response = $this->actingAs($this->admin)
            ->get(route('admin.roles.edit', $member->role))
            ->assertOk();

        // Two revisions of ABMS-01, but one checkbox: a grant covers the family.
        $this->assertSame(['SOP-ABMS-01', 'SOP-HSE-01'], $response->viewData('catalogue')->pluck('code')->all());
        $this->assertSame(['SOP-ABMS-01'], $response->viewData('granted'));
    }

    public function test_grants_can_be_added_and_removed_together(): void
    {
        $member = $this->member(['SOP-ABMS-01', 'SOP-ABMS-02'], 'finance');

        $this->actingAs($this->admin)
            ->put(route('admin.roles.update', $member->role), ['sop_codes' => ['SOP-ABMS-02', 'SOP-HSE-01']])
            ->assertRedirect(route('admin.roles.index'));

        $this->assertSame(
            ['SOP-ABMS-02', 'SOP-HSE-01'],
            RoleSopAccess::where('role_id', $member->role_id)->orderBy('sop_code')->pluck('sop_code')->all()
        );
    }

    public function test_every_grant_can_be_revoked(): void
    {
        $member = $this->member(['SOP-ABMS-01'], 'finance');

        $this->actingAs($this->admin)
            ->put(route('admin.roles.update', $member->role), [])
            ->assertRedirect();

        $this->assertSame(0, RoleSopAccess::where('role_id', $member->role_id)->count());
    }

    public function test_changing_grants_is_logged(): void
    {
        $member = $this->member([], 'finance');

        $this->actingAs($this->admin)->put(route('admin.roles.update', $member->role), [
            'sop_codes' => ['SOP-ABMS-01', 'SOP-ABMS-02'],
        ]);

        $this->assertDatabaseHas('activity_logs', [
            'action' => 'edit',
            'subject_type' => 'Role',
            'description' => 'Set Finance access to 2 SOPs',
        ]);
    }

    public function test_the_admin_role_has_no_editor(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.roles.edit', $this->admin->role))
            ->assertRedirect(route('admin.roles.index'));
    }

    // ---- gallery access -------------------------------------------------

    public function test_an_unconfigured_role_keeps_the_old_gallery_rules(): void
    {
        $member = $this->member([], 'finance');
        $hrd = $this->fullAccessMember();

        $this->assertTrue($member->can('video.view'));
        $this->assertTrue($member->can('photo.view'));
        $this->assertFalse($member->can('photo.create'));
        $this->assertTrue($hrd->can('photo.delete'));
        $this->assertFalse($hrd->can('video.create'));
    }

    public function test_the_editor_grants_each_gallery_verb_separately(): void
    {
        $member = $this->member([], 'finance');

        $this->actingAs($this->admin)
            ->get(route('admin.roles.edit', $member->role))
            ->assertOk()
            ->assertSee('value="video.create"', false);

        $this->actingAs($this->admin)
            ->put(route('admin.roles.update', $member->role), ['media_access' => ['video.view', 'video.create']])
            ->assertRedirect(route('admin.roles.index'));

        $member = $member->fresh();
        $this->actingAs($member)->get(route('videos.create'))->assertOk();
        $this->actingAs($member)->get(route('photos.index'))->assertForbidden();
        $this->assertFalse($member->can('video.delete'));
    }

    public function test_full_access_does_not_imply_gallery_access(): void
    {
        $hrd = $this->fullAccessMember();

        $this->actingAs($this->admin)
            ->put(route('admin.roles.update', $hrd->role), ['media_access' => ['photo.view']])
            ->assertRedirect(route('admin.roles.index'));

        $hrd = $hrd->fresh();
        $this->actingAs($hrd)->get(route('photos.create'))->assertForbidden();
        $this->actingAs($hrd)->get(route('videos.index'))->assertForbidden();
        $this->actingAs($hrd)->get(route('photos.index'))->assertOk()->assertDontSee(route('photos.create'));
    }

    public function test_an_unknown_gallery_ability_is_refused(): void
    {
        $member = $this->member([], 'finance');

        $this->actingAs($this->admin)
            ->put(route('admin.roles.update', $member->role), ['media_access' => ['administer']])
            ->assertSessionHasErrors('media_access.0');
    }
}
