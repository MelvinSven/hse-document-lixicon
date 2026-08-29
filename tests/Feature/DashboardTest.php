<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Form;
use App\Models\FormTemplate;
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

    /** Both panels cut to five rows on 2026-08-27. */
    public function test_the_recent_panels_stop_at_five_rows(): void
    {
        $this->sopWithRecords('SOP-HSE-01', 9);

        for ($i = 0; $i < 9; $i++) {
            ActivityLog::create([
                'action' => 'upload',
                'subject_type' => 'Record',
                'subject_id' => 1,
                'description' => 'Entri '.$i,
            ]);
        }

        $response = $this->actingAs($this->admin())->get(route('dashboard'))->assertOk();

        $this->assertCount(5, $response->viewData('recentRecords'));
        $this->assertCount(5, $response->viewData('activity'));
    }

    /**
     * Filing is what /unggahan is for, and the navigation bar already carries
     * it. The panel reports (2026-08-27).
     */
    public function test_the_uploads_panel_carries_no_upload_button(): void
    {
        $this->sopWithRecords('SOP-HSE-01', 1);

        $this->actingAs($this->admin())
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('Unggah arsip dokumen');
    }

    /**
     * The form the scan was filed against, linked to its own page — where the
     * rest of what was filed under it is listed, and where its blank sits. The
     * column carried the blank itself until 2026-08-27.
     */
    public function test_the_uploads_panel_links_to_the_form_the_scan_was_filed_against(): void
    {
        $sop = Sop::factory()->create(['sop_code' => 'SOP-HSE-01']);
        $form = Form::factory()->for($sop)->create([
            'form_code' => 'F-HSE-01.01',
            'form_name' => 'Laporan Inspeksi',
        ]);
        Record::factory()->for($form)->create(['title' => 'Laporan HSE']);

        $this->actingAs($this->admin())
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee(route('forms.show', $form), false)
            ->assertSee('Laporan Inspeksi')
            ->assertSee($form->codeWithRevision());
    }

    /**
     * The blank is no longer on this panel, and the download route with it —
     * the form page is where it belongs.
     */
    public function test_the_uploads_panel_no_longer_carries_the_blank(): void
    {
        $sop = Sop::factory()->create(['sop_code' => 'SOP-HSE-01']);
        $form = Form::factory()->for($sop)->create(['form_code' => 'F-HSE-01.01']);
        $template = FormTemplate::factory()->create(['form_id' => $form->id, 'original_filename' => 'kehadiran.docx']);
        Record::factory()->for($form)->create(['title' => 'Laporan HSE']);

        $this->actingAs($this->admin())
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('kehadiran.docx')
            ->assertDontSee(route('templates.download', $template), false);
    }

    /** Said once, in the Formulir column, rather than twice. */
    public function test_the_form_code_is_not_repeated_under_the_title(): void
    {
        $sop = Sop::factory()->create(['sop_code' => 'SOP-HSE-01']);
        $form = Form::factory()->for($sop)->create(['form_code' => 'F-HSE-01.01']);
        Record::factory()->for($form)->create(['title' => 'Laporan HSE']);

        $content = $this->actingAs($this->admin())->get(route('dashboard'))->assertOk()->getContent();

        $this->assertSame(1, substr_count($content, $form->codeWithRevision()));
    }

    /**
     * The dashboard's tables wear the quiet header (2026-08-29): its two panels
     * already carry their own titled header bars, and the accent band under one
     * of those read as a second heading. Every other sheet in the archive keeps
     * the band, because there the table is the page.
     */
    public function test_the_panels_wear_the_quiet_table_header(): void
    {
        $this->sopWithRecords('SOP-HSE-01', 1);
        ActivityLog::create([
            'user_id' => null,
            'action' => 'upload',
            'subject_type' => 'Record',
            'subject_id' => 1,
            'description' => 'Mengunggah sesuatu',
        ]);

        $admin = $this->admin();

        $dashboard = $this->actingAs($admin)->get(route('dashboard'))->getContent();

        // Both panels, so a table added later does not quietly keep the band.
        $this->assertSame(2, substr_count($dashboard, 'sheet sheet-quiet'));

        // And nowhere else: the master list is the page its table is on.
        $this->assertStringNotContainsString(
            'sheet-quiet',
            $this->actingAs($admin)->get(route('sops.index'))->getContent()
        );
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
