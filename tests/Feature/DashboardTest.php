<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Form;
use App\Models\Record;
use App\Models\Sop;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The summary screen. Two things are worth pinning: every figure on it is
 * scoped like the listing it summarises, and the activity panel hangs on
 * 'administer' rather than on full access — the same split MasterListCategoryTest
 * pins one screen over.
 */
class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_totals_count_only_what_the_role_may_reach(): void
    {
        $mine = $this->sopWithRecords('SOP-HSE-01', 3);
        $this->sopWithRecords('SOP-PRC-01', 5);

        $response = $this->actingAs($this->member(['SOP-HSE-01'], 'hse'))
            ->get(route('dashboard'))
            ->assertOk();

        $response->assertViewHas('sopCount', 1);
        $response->assertViewHas('formCount', 1);
        $response->assertViewHas('recordCount', 3);
        $this->assertSame($mine->id, $response->viewData('recentRecords')->first()->form->sop_id);
    }

    public function test_an_admin_counts_the_whole_archive(): void
    {
        $this->sopWithRecords('SOP-HSE-01', 3);
        $this->sopWithRecords('SOP-PRC-01', 5);

        $this->actingAs($this->admin())
            ->get(route('dashboard'))
            ->assertOk()
            ->assertViewHas('sopCount', 2)
            ->assertViewHas('recordCount', 8);
    }

    public function test_recent_uploads_do_not_leak_another_departments_titles(): void
    {
        $this->sopWithRecords('SOP-HSE-01', 1, 'Laporan HSE');
        $this->sopWithRecords('SOP-PRC-01', 1, 'Pesanan Pembelian');

        $this->actingAs($this->member(['SOP-HSE-01'], 'hse'))
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Laporan HSE')
            ->assertDontSee('Pesanan Pembelian');
    }

    /**
     * created_at, not record_date: a scan filed today of paper signed last year
     * is this month's throughput, which is the figure the tile reports.
     */
    public function test_this_months_tile_counts_uploads_not_record_dates(): void
    {
        $sop = $this->sopWithRecords('SOP-HSE-01', 0);
        $form = $sop->forms()->first();

        Record::factory()->for($form)->create([
            'record_date' => now()->subYears(2),
            'created_at' => now(),
        ]);
        Record::factory()->for($form)->create([
            'record_date' => now(),
            'created_at' => now()->subMonths(2),
        ]);

        $this->actingAs($this->admin())
            ->get(route('dashboard'))
            ->assertOk()
            ->assertViewHas('recordCount', 2)
            ->assertViewHas('recordsThisMonth', 1);
    }

    public function test_an_admin_sees_the_activity_panel(): void
    {
        $sop = Sop::factory()->create(['sop_code' => 'SOP-HSE-01']);
        ActivityLog::record('edit', $sop, 'Mengubah SOP SOP-HSE-01');

        $this->actingAs($this->admin())
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Aktivitas terbaru')
            ->assertSee('Mengubah SOP SOP-HSE-01');
    }

    /**
     * The trap. A full-access role passes every gate through the Gate::before
     * bypass except 'administer', and the activity log is on the far side of
     * that line — its subjects are polymorphic and cannot be scoped per role.
     */
    public function test_a_full_access_role_does_not_see_the_activity_panel(): void
    {
        $sop = Sop::factory()->create(['sop_code' => 'SOP-HSE-01']);
        ActivityLog::record('edit', $sop, 'Mengubah SOP SOP-HSE-01');

        $response = $this->actingAs($this->fullAccessMember())
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('Aktivitas terbaru')
            ->assertDontSee('Mengubah SOP SOP-HSE-01');

        $response->assertViewHas('activity', null);
    }

    public function test_a_department_role_does_not_see_the_activity_panel(): void
    {
        $sop = Sop::factory()->create(['sop_code' => 'SOP-HSE-01']);
        ActivityLog::record('edit', $sop, 'Mengubah SOP SOP-HSE-01');

        $this->actingAs($this->member(['SOP-HSE-01'], 'hse'))
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('Mengubah SOP SOP-HSE-01');
    }

    /**
     * Form::scopeVisibleTo was added for this tile and has no other caller, so
     * the count across two SOPs is what pins it.
     */
    public function test_the_form_tile_counts_only_forms_under_granted_sops(): void
    {
        $mine = $this->sopWithRecords('SOP-HSE-01', 0);
        Form::factory()->for($mine)->create(['form_code' => 'F-HSE-02']);

        $this->sopWithRecords('SOP-PRC-01', 0);

        $this->actingAs($this->member(['SOP-HSE-01'], 'hse'))
            ->get(route('dashboard'))
            ->assertOk()
            ->assertViewHas('formCount', 2);
    }

    public function test_the_help_card_moved_from_the_master_list_to_the_dashboard(): void
    {
        $user = $this->admin();

        $this->actingAs($user)->get(route('dashboard'))->assertOk()->assertSee('Butuh bantuan?');
        $this->actingAs($user)->get(route('sops.index'))->assertOk()->assertDontSee('Butuh bantuan?');
    }

    public function test_the_dashboard_is_behind_authentication(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
    }

    /** An SOP with one form and $records scans filed under it. */
    private function sopWithRecords(string $code, int $records, string $title = 'Rekaman'): Sop
    {
        $sop = Sop::factory()->create(['sop_code' => $code]);
        $form = Form::factory()->for($sop)->create(['form_code' => 'F-'.$code]);

        Record::factory()->count($records)->for($form)->create([
            'title' => $title,
            'uploaded_by' => User::factory(),
        ]);

        return $sop;
    }
}
