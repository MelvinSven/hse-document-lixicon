<?php

namespace Tests\Feature;

use App\Models\Form;
use App\Models\Record;
use App\Models\Sop;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The HRD shape, split out on 2026-08-24: every document, none of the
 * administration. What pins the boundary is the second half — a role that
 * reaches the whole archive must still be refused the account manager, the
 * grant matrix and the activity log.
 */
class FullAccessRoleTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_sees_every_sop_without_a_single_grant(): void
    {
        $sops = Sop::factory()->count(3)->create();
        $user = $this->fullAccessMember();

        $this->assertSame([], $user->accessibleSopCodes());
        $this->assertSame(3, Sop::visibleTo($user)->count());

        $response = $this->actingAs($user)->get(route('sops.index'))->assertOk();

        foreach ($sops as $sop) {
            $response->assertSee($sop->sop_code);
        }
    }

    public function test_it_reads_a_record_filed_by_another_department(): void
    {
        $record = Record::factory()->create();
        $user = $this->fullAccessMember();

        $this->assertSame(1, Record::visibleTo($user)->count());

        $this->actingAs($user)
            ->get(route('records.edit', $record))
            ->assertOk();
    }

    public function test_it_creates_edits_and_deletes_an_sop(): void
    {
        $user = $this->fullAccessMember();

        $this->actingAs($user)->post(route('sops.store'), [
            'sop_code' => 'SOP-FULL-01',
            'current_revision' => 'Rev.0',
            'sop_name' => 'Filed By HRD',
        ])->assertRedirect();

        $sop = Sop::where('sop_code', 'SOP-FULL-01')->firstOrFail();

        $this->actingAs($user)->put(route('sops.update', $sop), [
            'sop_code' => 'SOP-FULL-01',
            'current_revision' => 'Rev.1',
            'sop_name' => 'Renamed By HRD',
        ])->assertRedirect();

        $this->assertDatabaseHas('sops', ['id' => $sop->id, 'sop_name' => 'Renamed By HRD']);

        $this->actingAs($user)->delete(route('sops.destroy', $sop))->assertRedirect();

        $this->assertDatabaseMissing('sops', ['id' => $sop->id]);
    }

    public function test_it_uploads_and_deletes_a_form_in_a_foreign_sop(): void
    {
        $sop = Sop::factory()->create();
        $user = $this->fullAccessMember();

        $this->actingAs($user)->post(route('forms.store', $sop), [
            'form_code' => 'FRM-FULL-01',
            'current_revision' => 'Rev.0',
            'form_name' => 'Filed By HRD',
        ])->assertRedirect();

        $form = Form::where('form_code', 'FRM-FULL-01')->firstOrFail();

        $this->actingAs($user)->delete(route('forms.destroy', $form))->assertRedirect();

        $this->assertDatabaseMissing('forms', ['id' => $form->id]);
    }

    public function test_it_is_refused_the_activity_log(): void
    {
        $this->actingAs($this->fullAccessMember())
            ->get(route('activity'))
            ->assertForbidden();
    }

    public function test_it_is_refused_account_management(): void
    {
        $user = $this->fullAccessMember();

        $this->actingAs($user)->get(route('admin.users.index'))->assertForbidden();
        $this->actingAs($user)->get(route('admin.users.create'))->assertForbidden();
        $this->actingAs($user)->post(route('admin.users.store'), [
            'name' => 'Smuggled',
            'username' => 'smuggled',
            'password' => 'password123',
        ])->assertForbidden();

        $this->assertDatabaseMissing('users', ['username' => 'smuggled']);
    }

    public function test_it_is_refused_the_grant_matrix(): void
    {
        $user = $this->fullAccessMember();
        $other = $this->member(['SOP-OTH-01'], 'other');

        $this->actingAs($user)->get(route('admin.roles.index'))->assertForbidden();
        $this->actingAs($user)->get(route('admin.roles.edit', $other->role))->assertForbidden();
        $this->actingAs($user)->put(route('admin.roles.update', $other->role), [
            'sop_codes' => [],
        ])->assertForbidden();

        $this->assertSame(['SOP-OTH-01'], $other->role->fresh()->sopCodes());
    }

    public function test_the_nav_offers_it_no_admin_links(): void
    {
        $this->actingAs($this->fullAccessMember())
            ->get(route('sops.index'))
            ->assertOk()
            ->assertDontSee(route('admin.users.index'))
            ->assertDontSee(route('activity'));
    }

    public function test_its_sop_grants_cannot_be_narrowed_by_an_admin(): void
    {
        $user = $this->fullAccessMember();
        Sop::factory()->create(['sop_code' => 'SOP-HSE-01']);

        // The editor opens for the gallery boxes only; no SOP list is offered.
        $this->actingAs($this->admin())
            ->get(route('admin.roles.edit', $user->role))
            ->assertOk()
            ->assertSee('Akses Video dan Foto')
            ->assertDontSee('SOP-HSE-01');

        // And a posted SOP list is ignored rather than narrowing it.
        $this->actingAs($this->admin())
            ->put(route('admin.roles.update', $user->role), ['sop_codes' => ['SOP-HSE-01']])
            ->assertRedirect(route('admin.roles.index'));

        $this->assertSame([], $user->role->fresh()->sopCodes());
        $this->assertTrue($user->fresh()->hasFullAccess());
    }
}
