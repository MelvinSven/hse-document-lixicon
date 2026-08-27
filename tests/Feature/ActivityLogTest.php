<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Form;
use App\Models\Record;
use App\Models\Sop;
use Carbon\CarbonInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Upload and edit events only. Deletions are not logged — SPEC.md §8, where that
 * exposure is recorded as a deliberate decision.
 */
class ActivityLogTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_log_is_empty_to_begin_with(): void
    {
        $this->actingAs($this->admin())
            ->get(route('activity'))
            ->assertOk()
            ->assertSee('Belum ada aktivitas yang tercatat.');
    }

    public function test_entries_name_the_user_who_caused_them(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('sops.store'), [
            'sop_code' => 'SOP-LOG-01',
            'current_revision' => 'Rev.0',
            'sop_name' => 'Logged Procedure',
        ]);

        $this->actingAs($admin)
            ->get(route('activity'))
            ->assertOk()
            ->assertSee('Membuat SOP SOP-LOG-01/Rev.0 — Logged Procedure')
            ->assertSee($admin->name);
    }

    public function test_the_newest_entry_comes_first(): void
    {
        $admin = $this->admin();

        foreach (['First', 'Second'] as $index => $name) {
            $this->actingAs($admin)->post(route('sops.store'), [
                'sop_code' => 'SOP-ORD-0'.($index + 1),
                'current_revision' => 'Rev.0',
                'sop_name' => $name,
            ]);
        }

        $this->actingAs($admin)
            ->get(route('activity'))
            ->assertOk()
            ->assertSeeInOrder(['Second', 'First']);
    }

    public function test_the_four_subject_types_all_reach_the_log(): void
    {
        Storage::fake('local');
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('sops.store'), [
            'sop_code' => 'SOP-LOG-01',
            'current_revision' => 'Rev.0',
            'sop_name' => 'Logged Procedure',
        ]);

        $sop = Sop::whereSopCode('SOP-LOG-01')->firstOrFail();

        $this->actingAs($admin)->post(route('forms.store', $sop), [
            'form_code' => 'F-LOG-01.01',
            'form_name' => 'Logged Form',
            'current_revision' => 'Rev.0',
        ]);

        $form = Form::whereFormCode('F-LOG-01.01')->firstOrFail();

        $this->actingAs($admin)->post(route('templates.store', $form), [
            'template' => UploadedFile::fake()->create('blank.docx', 40),
        ]);

        $this->actingAs($admin)->post(route('records.store', $form), [
            'file' => UploadedFile::fake()->create('scan.pdf', 40, 'application/pdf'),
            'title' => 'A scan',
            'record_date' => '2026-01-15',
        ], ['Accept' => 'application/json']);

        $this->assertEqualsCanonicalizing(
            ['Sop', 'Form', 'FormTemplate', 'Record'],
            ActivityLog::distinct()->pluck('subject_type')->all()
        );
    }

    public function test_edits_are_recorded_as_well_as_uploads(): void
    {
        $admin = $this->admin();
        $sop = Sop::factory()->create(['sop_name' => 'Before']);

        $this->actingAs($admin)->put(route('sops.update', $sop), [
            'sop_code' => $sop->sop_code,
            'current_revision' => $sop->current_revision,
            'sop_name' => 'After',
        ]);

        $this->assertDatabaseHas('activity_logs', ['action' => 'edit', 'subject_type' => 'Sop']);
    }

    /** Every deletion path in the system, confirmed silent in one place. */
    public function test_no_deletion_of_any_kind_is_logged(): void
    {
        Storage::fake('local');
        $admin = $this->admin();

        $record = Record::factory()->create();
        Storage::disk('local')->put($record->file_path, 'x');
        $form = $record->form;
        $sop = $form->sop;

        ActivityLog::query()->delete();

        $this->actingAs($admin)->delete(route('records.destroy', $record));
        $this->actingAs($admin)->delete(route('forms.destroy', $form));
        $this->actingAs($admin)->delete(route('sops.destroy', $sop));

        $this->assertSame(0, ActivityLog::count());
        $this->assertDatabaseCount('sops', 0);
    }

    /**
     * Pruning the log, added 2026-08-26. Admin only, like reading it — this is
     * the audit trail, and the ability to remove a row from it is the ability to
     * hide what the row recorded (SPEC.md §8).
     */
    public function test_an_admin_can_delete_one_entry(): void
    {
        $admin = $this->admin();
        $keep = ActivityLog::create([
            'user_id' => $admin->id,
            'action' => 'edit',
            'subject_type' => 'Sop',
            'subject_id' => 1,
            'description' => 'Entri yang dipertahankan',
        ]);
        $drop = ActivityLog::create([
            'user_id' => $admin->id,
            'action' => 'upload',
            'subject_type' => 'Record',
            'subject_id' => 2,
            'description' => 'Entri yang dihapus',
        ]);

        $this->actingAs($admin)
            ->from(route('activity'))
            ->delete(route('activity.destroy', $drop))
            ->assertRedirect(route('activity'))
            ->assertSessionHas('status');

        $this->assertDatabaseMissing('activity_logs', ['id' => $drop->id]);
        $this->assertDatabaseHas('activity_logs', ['id' => $keep->id]);
    }

    /**
     * Removing an entry writes none. Every deletion in this system is silent
     * (§8), and a row saying a row was removed would be the next one pruned.
     */
    public function test_deleting_an_entry_is_not_itself_logged(): void
    {
        $admin = $this->admin();
        $entry = ActivityLog::create([
            'user_id' => $admin->id,
            'action' => 'upload',
            'subject_type' => 'Record',
            'subject_id' => 1,
            'description' => 'Entri yang dihapus',
        ]);

        $this->actingAs($admin)->delete(route('activity.destroy', $entry));

        $this->assertSame(0, ActivityLog::count());
    }

    /**
     * The trap the rest of the suite pins one screen over: a full-access role
     * passes every gate through the Gate::before bypass except 'administer'.
     * HRD reaches every document and neither reads nor prunes this.
     */
    public function test_a_full_access_role_cannot_delete_an_entry(): void
    {
        $entry = ActivityLog::create([
            'user_id' => $this->admin()->id,
            'action' => 'edit',
            'subject_type' => 'Sop',
            'subject_id' => 1,
            'description' => 'Entri yang dipertahankan',
        ]);

        $this->actingAs($this->fullAccessMember())
            ->delete(route('activity.destroy', $entry))
            ->assertForbidden();

        $this->assertDatabaseHas('activity_logs', ['id' => $entry->id]);
    }

    public function test_a_department_role_cannot_delete_an_entry(): void
    {
        $entry = ActivityLog::create([
            'user_id' => $this->admin()->id,
            'action' => 'edit',
            'subject_type' => 'Sop',
            'subject_id' => 1,
            'description' => 'Entri yang dipertahankan',
        ]);

        $this->actingAs($this->member(['SOP-HSE-01'], 'hse'))
            ->delete(route('activity.destroy', $entry))
            ->assertForbidden();

        $this->assertDatabaseHas('activity_logs', ['id' => $entry->id]);
    }

    public function test_a_guest_cannot_delete_an_entry(): void
    {
        $entry = ActivityLog::create([
            'user_id' => $this->admin()->id,
            'action' => 'edit',
            'subject_type' => 'Sop',
            'subject_id' => 1,
            'description' => 'Entri yang dipertahankan',
        ]);

        $this->delete(route('activity.destroy', $entry))->assertRedirect(route('login'));

        $this->assertDatabaseHas('activity_logs', ['id' => $entry->id]);
    }

    /**
     * Ticking several rows and deleting them in one go (2026-08-26). Same gate
     * and same silence as the per-row action — this is that with a longer list.
     */
    public function test_an_admin_can_delete_several_entries_at_once(): void
    {
        $admin = $this->admin();
        $entries = collect(range(1, 4))->map(fn (int $i) => ActivityLog::create([
            'user_id' => $admin->id,
            'action' => 'edit',
            'subject_type' => 'Sop',
            'subject_id' => $i,
            'description' => "Entri nomor {$i}",
        ]));

        $drop = $entries->take(3);
        $keep = $entries->last();

        $this->actingAs($admin)
            ->from(route('activity'))
            ->delete(route('activity.destroyMany'), ['ids' => $drop->pluck('id')->all()])
            ->assertRedirect(route('activity'))
            ->assertSessionHas('status', '3 entri aktivitas dihapus.');

        $this->assertSame(1, ActivityLog::count());
        $this->assertDatabaseHas('activity_logs', ['id' => $keep->id]);
    }

    /**
     * The count reports what was removed, not what was asked for: a stale page
     * can tick a row somebody else has already deleted.
     */
    public function test_the_count_reports_the_rows_actually_removed(): void
    {
        $admin = $this->admin();
        $entry = ActivityLog::create([
            'user_id' => $admin->id,
            'action' => 'edit',
            'subject_type' => 'Sop',
            'subject_id' => 1,
            'description' => 'Entri nomor 1',
        ]);

        $this->actingAs($admin)
            ->from(route('activity'))
            ->delete(route('activity.destroyMany'), ['ids' => [$entry->id, $entry->id + 5000]])
            ->assertRedirect(route('activity'))
            ->assertSessionHas('status', '1 entri aktivitas dihapus.');
    }

    public function test_deleting_nothing_is_refused_and_removes_nothing(): void
    {
        $admin = $this->admin();
        ActivityLog::create([
            'user_id' => $admin->id,
            'action' => 'edit',
            'subject_type' => 'Sop',
            'subject_id' => 1,
            'description' => 'Entri yang dipertahankan',
        ]);

        $this->actingAs($admin)
            ->from(route('activity'))
            ->delete(route('activity.destroyMany'), ['ids' => []])
            ->assertRedirect(route('activity'))
            ->assertSessionHasErrors('ids');

        $this->assertSame(1, ActivityLog::count());
    }

    public function test_a_bulk_delete_is_not_itself_logged(): void
    {
        $admin = $this->admin();
        $ids = collect(range(1, 3))->map(fn (int $i) => ActivityLog::create([
            'user_id' => $admin->id,
            'action' => 'upload',
            'subject_type' => 'Record',
            'subject_id' => $i,
            'description' => "Entri nomor {$i}",
        ])->id)->all();

        $this->actingAs($admin)->delete(route('activity.destroyMany'), ['ids' => $ids]);

        $this->assertSame(0, ActivityLog::count());
    }

    /** The same trap the per-row action is pinned against, one route over. */
    public function test_a_full_access_role_cannot_bulk_delete(): void
    {
        $entry = ActivityLog::create([
            'user_id' => $this->admin()->id,
            'action' => 'edit',
            'subject_type' => 'Sop',
            'subject_id' => 1,
            'description' => 'Entri yang dipertahankan',
        ]);

        $this->actingAs($this->fullAccessMember())
            ->delete(route('activity.destroyMany'), ['ids' => [$entry->id]])
            ->assertForbidden();

        $this->assertDatabaseHas('activity_logs', ['id' => $entry->id]);
    }

    public function test_a_guest_cannot_bulk_delete(): void
    {
        $entry = ActivityLog::create([
            'user_id' => $this->admin()->id,
            'action' => 'edit',
            'subject_type' => 'Sop',
            'subject_id' => 1,
            'description' => 'Entri yang dipertahankan',
        ]);

        $this->delete(route('activity.destroyMany'), ['ids' => [$entry->id]])
            ->assertRedirect(route('login'));

        $this->assertDatabaseHas('activity_logs', ['id' => $entry->id]);
    }

    /**
     * The checkboxes post through a form that does not wrap the table, because
     * the rows carry their own delete forms and nesting them would be invalid.
     * Both halves of that arrangement are pinned here: the form exists outside,
     * and every box points at it by id.
     */
    public function test_the_checkboxes_post_through_a_form_outside_the_table(): void
    {
        $admin = $this->admin();
        $entry = ActivityLog::create([
            'user_id' => $admin->id,
            'action' => 'edit',
            'subject_type' => 'Sop',
            'subject_id' => 1,
            'description' => 'Entri nomor 1',
        ]);

        $content = $this->actingAs($admin)->get(route('activity'))->assertOk()->getContent();

        $this->assertStringContainsString('id="activity-bulk"', $content);
        $this->assertStringContainsString('form="activity-bulk" name="ids[]" value="'.$entry->id.'"', $content);
        // The form is closed before the table opens.
        $this->assertLessThan(strpos($content, '<table'), strpos($content, '</form>'));
    }

    /** Deleting from page three leaves you on page three, not back at the top. */
    public function test_the_delete_returns_to_the_page_it_was_made_from(): void
    {
        $admin = $this->admin();

        for ($i = 0; $i < 55; $i++) {
            ActivityLog::create([
                'user_id' => $admin->id,
                'action' => 'edit',
                'subject_type' => 'Sop',
                'subject_id' => 1,
                'description' => "Entry number {$i}",
            ]);
        }

        $entry = ActivityLog::latest('id')->firstOrFail();
        $page2 = route('activity', ['page' => 2]);

        $this->actingAs($admin)
            ->from($page2)
            ->delete(route('activity.destroy', $entry))
            ->assertRedirect($page2);
    }

    /**
     * The calendar picker, added 2026-08-27. whereDate rather than an equality:
     * created_at is a timestamp, and an equality on a day would only ever match
     * the stroke of midnight.
     */
    public function test_the_log_can_be_filtered_to_one_day(): void
    {
        $this->entry('Kemarin', now()->subDay());
        $this->entry('Hari ini');

        $this->actingAs($this->admin())
            ->get(route('activity', ['tanggal' => now()->toDateString()]))
            ->assertOk()
            ->assertSee('Hari ini')
            ->assertDontSee('Kemarin');
    }

    public function test_a_day_with_no_activity_says_so_and_keeps_the_picker(): void
    {
        $this->entry('Hari ini');

        $this->actingAs($this->admin())
            ->get(route('activity', ['tanggal' => now()->subMonth()->toDateString()]))
            ->assertOk()
            ->assertSee('Tidak ada aktivitas pada tanggal itu.')
            // The control that got you here has to still be on the page.
            ->assertSee('name="tanggal"', false);
    }

    public function test_no_date_lists_the_whole_log(): void
    {
        $this->entry('Kemarin', now()->subDay());
        $this->entry('Hari ini');

        $this->actingAs($this->admin())
            ->get(route('activity'))
            ->assertOk()
            ->assertSee('Kemarin')
            ->assertSee('Hari ini');
    }

    /** Only a hand-edited URL produces this; a date input cannot. */
    public function test_an_unparseable_date_is_refused(): void
    {
        $this->actingAs($this->admin())
            ->get(route('activity', ['tanggal' => 'kemarin']))
            ->assertSessionHasErrors('tanggal');
    }

    /** The pager has to keep the day it is paging through. */
    public function test_pagination_keeps_the_chosen_day(): void
    {
        for ($i = 0; $i < 60; $i++) {
            $this->entry('Entri '.$i);
        }

        $this->actingAs($this->admin())
            ->get(route('activity', ['tanggal' => now()->toDateString()]))
            ->assertOk()
            ->assertSee('tanggal='.now()->toDateString(), false);
    }

    /**
     * One log row, optionally backdated. created_at is not fillable — it is set
     * on insert like any timestamp — so a chosen day has to be written after
     * the row exists.
     */
    private function entry(string $description, ?CarbonInterface $at = null): ActivityLog
    {
        $entry = ActivityLog::create([
            'action' => 'upload',
            'subject_type' => 'Record',
            'subject_id' => 1,
            'description' => $description,
        ]);

        if ($at !== null) {
            $entry->created_at = $at;
            $entry->save();
        }

        return $entry;
    }

    public function test_the_log_paginates(): void
    {
        $admin = $this->admin();

        for ($i = 0; $i < 55; $i++) {
            ActivityLog::create([
                'user_id' => $admin->id,
                'action' => 'edit',
                'subject_type' => 'Sop',
                'subject_id' => 1,
                'description' => "Entry number {$i}",
            ]);
        }

        $response = $this->actingAs($admin)->get(route('activity'))->assertOk();

        $response->assertSee('Entry number 54');
        $this->assertCount(50, $response->viewData('entries'));
        $this->assertSame(55, $response->viewData('entries')->total());
    }
}
