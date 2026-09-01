<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Form;
use App\Models\Sop;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SopCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_master_list_lists_sops_with_their_counts(): void
    {
        $sop = Sop::factory()->create(['sop_name' => 'Training']);
        Form::factory()->count(3)->create(['sop_id' => $sop->id]);

        $this->actingAs($this->admin())
            ->get(route('sops.index'))
            ->assertOk()
            ->assertSee('Training')
            ->assertSee($sop->sop_code);
    }

    /**
     * Every form row on an SOP's page carries a Lihat control (2026-08-28).
     * The code and the name still link to the same place — a table of names
     * that are not clickable reads as dead — but the Aksi column is where
     * people look for a named control.
     */
    public function test_each_form_row_offers_a_view_action(): void
    {
        $sop = Sop::factory()->create();
        $form = Form::factory()->create(['sop_id' => $sop->id]);

        $this->actingAs($this->admin())
            ->get(route('sops.show', $sop))
            ->assertOk()
            ->assertSee('Lihat formulir '.$form->codeWithRevision());
    }

    public function test_an_empty_master_list_says_so(): void
    {
        $this->actingAs($this->admin())
            ->get(route('sops.index'))
            ->assertOk()
            ->assertSee('Belum ada SOP');
    }

    public function test_an_sop_can_be_created(): void
    {
        $this->actingAs($this->admin())
            ->post(route('sops.store'), [
                'sop_code' => 'SOP-NEW-01',
                'current_revision' => 'Rev.0',
                'sop_name' => 'Brand New Procedure',
            ])
            ->assertRedirect()
            ->assertSessionHas('status', 'SOP dibuat.');

        $this->assertDatabaseHas('sops', ['sop_code' => 'SOP-NEW-01', 'sop_name' => 'Brand New Procedure']);
    }

    public function test_creating_an_sop_is_logged(): void
    {
        $this->actingAs($this->admin())->post(route('sops.store'), [
            'sop_code' => 'SOP-LOG-01',
            'current_revision' => 'Rev.0',
            'sop_name' => 'Logged Procedure',
        ]);

        $this->assertDatabaseHas('activity_logs', [
            'action' => 'create',
            'subject_type' => 'Sop',
            'description' => 'Membuat SOP SOP-LOG-01/Rev.0 — Logged Procedure',
        ]);
    }

    public function test_every_field_is_required(): void
    {
        $this->actingAs($this->admin())
            ->post(route('sops.store'), [])
            ->assertSessionHasErrors(['sop_code', 'current_revision', 'sop_name']);
    }

    public function test_the_same_code_and_revision_cannot_be_filed_twice(): void
    {
        Sop::factory()->create(['sop_code' => 'SOP-DUP-01', 'current_revision' => 'Rev.0']);

        $this->actingAs($this->admin())
            ->post(route('sops.store'), [
                'sop_code' => 'SOP-DUP-01',
                'current_revision' => 'Rev.0',
                'sop_name' => 'Duplicate',
            ])
            ->assertSessionHasErrors('sop_code');
    }

    public function test_the_same_code_at_a_new_revision_is_a_separate_document(): void
    {
        Sop::factory()->create(['sop_code' => 'SOP-REV-01', 'current_revision' => 'Rev.0']);

        $this->actingAs($this->admin())
            ->post(route('sops.store'), [
                'sop_code' => 'SOP-REV-01',
                'current_revision' => 'Rev.1',
                'sop_name' => 'Reissued',
            ])
            ->assertRedirect();

        $this->assertSame(2, Sop::where('sop_code', 'SOP-REV-01')->count());
    }

    /**
     * The revision has a field of its own, and welding it onto the code or the
     * name gives the master list two answers to one question (2026-08-27).
     */
    #[DataProvider('revisionMarkers')]
    public function test_a_revision_marker_is_refused_in_the_code_and_the_name(string $marked): void
    {
        $this->actingAs($this->admin())
            ->post(route('sops.store'), [
                'sop_code' => $marked,
                'current_revision' => 'Rev.0',
                'sop_name' => 'Sesuatu',
            ])
            ->assertSessionHasErrors('sop_code');

        $this->actingAs($this->admin())
            ->post(route('sops.store'), [
                'sop_code' => 'SOP-OK-01',
                'current_revision' => 'Rev.0',
                'sop_name' => $marked,
            ])
            ->assertSessionHasErrors('sop_name');

        $this->assertDatabaseCount('sops', 0);
    }

    /** @return array<int, array<int, string>> */
    public static function revisionMarkers(): array
    {
        return [
            ['SOP-HRD-01/Rev.1'],
            ['SOP-HRD-01 Rev 2'],
            ['SOP-HRD-01 Revisi 3'],
            ['SOP-HRD-01 Revision 4'],
            ['SOP-HRD-01rev5'],
        ];
    }

    /**
     * The names the rule must not reject. "Management Review" is on the
     * catalogue, and SOP-REV-01 is a code whose middle segment is those three
     * letters — neither is a revision welded on.
     */
    #[DataProvider('innocentNames')]
    public function test_a_word_that_merely_starts_with_rev_is_allowed(string $code, string $name): void
    {
        $this->actingAs($this->admin())
            ->post(route('sops.store'), [
                'sop_code' => $code,
                'current_revision' => 'Rev.0',
                'sop_name' => $name,
            ])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('sops', ['sop_code' => $code]);
    }

    /** @return array<int, array<int, string>> */
    public static function innocentNames(): array
    {
        return [
            ['SOP-MR-01', 'Management Review'],
            ['SOP-REV-01', 'Tinjauan Ulang'],
            ['SOP-DOC-01', 'Reversal of Entries'],
        ];
    }

    /** The revision field itself is untouched — that is where a marker belongs. */
    public function test_the_revision_field_still_takes_a_revision(): void
    {
        $this->actingAs($this->admin())
            ->post(route('sops.store'), [
                'sop_code' => 'SOP-NEW-01',
                'current_revision' => 'Rev.7',
                'sop_name' => 'Prosedur Baru',
            ])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('sops', ['sop_code' => 'SOP-NEW-01', 'current_revision' => 'Rev.7']);
    }

    public function test_an_sop_shows_its_forms(): void
    {
        $sop = Sop::factory()->create();
        $form = Form::factory()->create(['sop_id' => $sop->id, 'form_name' => 'Competency Matrix']);

        $this->actingAs($this->admin())
            ->get(route('sops.show', $sop))
            ->assertOk()
            ->assertSee('Competency Matrix')
            ->assertSee($form->form_code);
    }

    public function test_an_sop_with_no_forms_says_so(): void
    {
        $this->actingAs($this->admin())
            ->get(route('sops.show', Sop::factory()->create()))
            ->assertOk()
            ->assertSee('SOP ini belum memiliki formulir.');
    }

    public function test_an_sop_can_be_edited(): void
    {
        $sop = Sop::factory()->create(['sop_name' => 'Old Name']);

        $this->actingAs($this->admin())
            ->put(route('sops.update', $sop), [
                'sop_code' => $sop->sop_code,
                'current_revision' => 'Rev.2',
                'sop_name' => 'New Name',
            ])
            ->assertRedirect()
            ->assertSessionHas('status', 'SOP diperbarui.');

        $this->assertSame('New Name', $sop->fresh()->sop_name);
        $this->assertSame('Rev.2', $sop->fresh()->current_revision);
    }

    public function test_an_empty_sop_can_be_deleted(): void
    {
        $sop = Sop::factory()->create();

        $this->actingAs($this->admin())
            ->delete(route('sops.destroy', $sop))
            ->assertRedirect(route('sops.index'))
            ->assertSessionHas('status', 'SOP dihapus.');

        $this->assertDatabaseMissing('sops', ['id' => $sop->id]);
    }

    /** Deleting an SOP must never quietly take a shelf of records with it. */
    public function test_an_sop_holding_forms_cannot_be_deleted(): void
    {
        $sop = Sop::factory()->create();
        Form::factory()->create(['sop_id' => $sop->id]);

        $this->actingAs($this->admin())
            ->delete(route('sops.destroy', $sop))
            ->assertSessionHasErrors('sop');

        $this->assertDatabaseHas('sops', ['id' => $sop->id]);
    }

    /** A stale grant would silently re-grant the code if it were recreated. */
    public function test_deleting_the_last_revision_clears_its_grants(): void
    {
        $sop = Sop::factory()->create(['sop_code' => 'SOP-GONE-01', 'current_revision' => 'Rev.0']);
        $this->member(['SOP-GONE-01']);

        $this->actingAs($this->admin())->delete(route('sops.destroy', $sop));

        $this->assertDatabaseMissing('role_sop_access', ['sop_code' => 'SOP-GONE-01']);
    }

    public function test_deleting_one_revision_keeps_the_grant_for_the_other(): void
    {
        $older = Sop::factory()->create(['sop_code' => 'SOP-KEEP-01', 'current_revision' => 'Rev.0']);
        Sop::factory()->create(['sop_code' => 'SOP-KEEP-01', 'current_revision' => 'Rev.1']);
        $this->member(['SOP-KEEP-01']);

        $this->actingAs($this->admin())->delete(route('sops.destroy', $older));

        $this->assertDatabaseHas('role_sop_access', ['sop_code' => 'SOP-KEEP-01']);
    }

    public function test_the_create_and_edit_screens_render(): void
    {
        $sop = Sop::factory()->create();

        $this->actingAs($this->admin())->get(route('sops.create'))->assertOk()->assertSee('Tambah SOP');
        $this->actingAs($this->admin())->get(route('sops.edit', $sop))->assertOk()->assertSee($sop->sop_code);
    }

    /**
     * The delete control moved into the edit card on 2026-08-29 and became a
     * button rather than a red link under it. A form cannot be nested in
     * another, so the button reaches its own form by id through the HTML `form`
     * attribute — see partials/delete-form. Both halves have to be on the page
     * or the button is inert, which is exactly the failure this catches.
     */
    public function test_the_delete_button_sits_in_the_card_and_carries_its_own_form(): void
    {
        $sop = Sop::factory()->create();

        $html = $this->actingAs($this->admin())->get(route('sops.edit', $sop))->getContent();

        $this->assertStringContainsString('form="sop-delete"', $html);
        $this->assertStringContainsString('id="sop-delete"', $html);

        // Inside the edit card: the button comes before the edit form closes,
        // and the detached form comes after it. Anchored on the edit form's own
        // action rather than on the first </form> on the page — the layout's
        // logout form in the header comes first.
        $opens = strpos($html, route('sops.update', $sop));
        $closes = strpos($html, '</form>', $opens);
        $button = strpos($html, 'form="sop-delete"');
        $detached = strpos($html, 'id="sop-delete"');

        $this->assertGreaterThan($opens, $button);
        $this->assertLessThan($closes, $button);
        $this->assertGreaterThan($closes, $detached);
    }

    public function test_deletion_is_not_logged(): void
    {
        $sop = Sop::factory()->create();
        ActivityLog::query()->delete();

        $this->actingAs($this->admin())->delete(route('sops.destroy', $sop));

        // SPEC.md §8: hard delete, nothing retained. Deliberate, not an oversight.
        $this->assertSame(0, ActivityLog::count());
    }

    /**
     * Aksi's Lihat opens the SOP's own page (2026-09-01). Every row on the
     * list offers it — the page behind it is one Sop::visibleTo has already
     * cleared — so it is not gated on editing the row the way Ubah and Hapus
     * are, and it is not the procedure PDF, whose Lihat sits in the Dokumen
     * SOP column beside its Unduh.
     */
    public function test_the_master_list_offers_a_view_action_for_the_sop_itself(): void
    {
        $sop = Sop::factory()->create(['sop_code' => 'SOP-ENG-01', 'current_revision' => 'Rev.3']);

        foreach ([$this->admin(), $this->member(['SOP-ENG-01'], 'engineering')] as $user) {
            $this->actingAs($user)
                ->get(route('sops.index'))
                ->assertOk()
                ->assertSee('Lihat '.$sop->codeWithRevision())
                ->assertSee(route('sops.show', $sop), false);
        }
    }
}
