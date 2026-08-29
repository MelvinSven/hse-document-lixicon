<?php

namespace Tests\Feature;

use App\Models\Form;
use App\Models\FormTemplate;
use App\Models\Record;
use App\Models\Sop;
use App\Models\SopDocument;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The finder above the master list: reach a blank template by name without
 * drilling into its SOP first.
 *
 * Filtering happens in the browser, so the rows are all in the response and
 * PHPUnit cannot exercise the hiding. What it can — and must — check is that
 * only reachable rows are ever sent, because an unmatched row is still a row in
 * the HTML.
 */
class TemplateFinderTest extends TestCase
{
    use RefreshDatabase;

    private function formWithBlank(Sop $sop, string $code, string $name, ?string $blank = null): Form
    {
        $form = Form::factory()->create([
            'sop_id' => $sop->id,
            'form_code' => $code,
            'form_name' => $name,
        ]);

        if ($blank) {
            FormTemplate::factory()->create(['form_id' => $form->id, 'original_filename' => $blank]);
        }

        return $form;
    }

    public function test_the_search_box_sits_on_the_master_list(): void
    {
        $this->actingAs($this->admin())
            ->get(route('sops.index'))
            ->assertOk()
            ->assertSee('Cari nama formulir, nama SOP, nama unggahan', false)
            ->assertSee('templateFinder(', false);
    }

    /**
     * Kode SOP and Kategori came out of the box on 2026-08-27. The box keeps
     * the free-text half; these two are picked from what the archive holds.
     */
    public function test_the_two_filters_sit_beside_the_box(): void
    {
        Sop::factory()->create(['sop_code' => 'SOP-HSE-01']);
        $this->member(['SOP-HSE-01'], 'hse');

        $this->actingAs($this->admin())
            ->get(route('sops.index'))
            ->assertOk()
            ->assertSee('Semua Kode SOP')
            ->assertSee('Semua Kategori')
            ->assertSee('SOP-HSE-01')
            // A real submit, always on screen: the box answers as you type and
            // the selects on change, but a form with three controls and no
            // button reads as broken (2026-08-27).
            ->assertSee('<button type="submit"', false);
    }

    /**
     * The button is the no-JS path as well as the visible one. Submitting the
     * three controls as a plain GET has to answer exactly as the live path does.
     */
    public function test_submitting_the_form_answers_without_javascript(): void
    {
        $hse = Sop::factory()->create(['sop_code' => 'SOP-HSE-01', 'sop_name' => 'Emergency']);
        $hrd = Sop::factory()->create(['sop_code' => 'SOP-HRD-01', 'sop_name' => 'Recruitment']);

        Record::factory()->create([
            'form_id' => $this->formWithBlank($hse, 'F-HSE-01.01', 'Drill Log')->id,
            'title' => 'Laporan kebakaran',
        ]);
        Record::factory()->create([
            'form_id' => $this->formWithBlank($hrd, 'F-HRD-01.01', 'Manpower Request')->id,
            'title' => 'Laporan rekrutmen',
        ]);

        $this->actingAs($this->admin())
            ->get(route('sops.index', ['q' => 'Laporan', 'sop' => 'SOP-HSE-01', 'kategori' => '']))
            ->assertOk()
            ->assertSee('Laporan kebakaran')
            ->assertDontSee('Laporan rekrutmen');
    }

    /** Kategori is the grant matrix seen sideways, so it is an Admin control. */
    public function test_the_kategori_filter_is_not_offered_to_a_department(): void
    {
        Sop::factory()->create(['sop_code' => 'SOP-HSE-01']);

        $this->actingAs($this->member(['SOP-HSE-01'], 'hse'))
            ->get(route('sops.index'))
            ->assertOk()
            ->assertSee('Semua Kode SOP')
            ->assertDontSee('Semua Kategori');
    }

    /** Only codes this role may reach are offered — the list is a disclosure. */
    public function test_the_kode_sop_filter_offers_only_reachable_codes(): void
    {
        Sop::factory()->create(['sop_code' => 'SOP-HSE-01']);
        Sop::factory()->create(['sop_code' => 'SOP-PRC-01']);

        $this->actingAs($this->member(['SOP-HSE-01'], 'hse'))
            ->get(route('sops.index'))
            ->assertOk()
            ->assertSee('SOP-HSE-01')
            ->assertDontSee('SOP-PRC-01');
    }

    /**
     * A filter with an empty box is a question in its own right — the uploads
     * half has to answer it rather than ask for a term.
     */
    public function test_the_kode_sop_filter_narrows_the_uploads_without_a_term(): void
    {
        $hse = Sop::factory()->create(['sop_code' => 'SOP-HSE-01', 'sop_name' => 'Emergency']);
        $hrd = Sop::factory()->create(['sop_code' => 'SOP-HRD-01', 'sop_name' => 'Recruitment']);

        Record::factory()->create([
            'form_id' => $this->formWithBlank($hse, 'F-HSE-01.01', 'Drill Log')->id,
            'title' => 'Fire drill June',
        ]);
        Record::factory()->create([
            'form_id' => $this->formWithBlank($hrd, 'F-HRD-01.01', 'Manpower Request')->id,
            'title' => 'Fire marshal intake',
        ]);

        $this->actingAs($this->admin())
            ->get(route('sops.index', ['sop' => 'SOP-HSE-01']))
            ->assertOk()
            ->assertSee('Fire drill June')
            ->assertDontSee('Fire marshal intake');
    }

    /** Exact, not a prefix: a code filter must not pull in what is filed under it. */
    public function test_the_kode_sop_filter_matches_the_whole_code(): void
    {
        $one = Sop::factory()->create(['sop_code' => 'SOP-HSE-01']);
        $two = Sop::factory()->create(['sop_code' => 'SOP-HSE-01-A']);

        Record::factory()->create([
            'form_id' => $this->formWithBlank($one, 'F-HSE-01.01', 'Drill Log')->id,
            'title' => 'Catatan pertama',
        ]);
        Record::factory()->create([
            'form_id' => $this->formWithBlank($two, 'F-HSE-01A.01', 'Drill Log A')->id,
            'title' => 'Catatan kedua',
        ]);

        $this->actingAs($this->admin())
            ->get(route('sops.index', ['sop' => 'SOP-HSE-01']))
            ->assertOk()
            ->assertSee('Catatan pertama')
            ->assertDontSee('Catatan kedua');
    }

    /** Both controls narrow together rather than either answering alone. */
    public function test_a_term_and_a_filter_narrow_together(): void
    {
        $hse = Sop::factory()->create(['sop_code' => 'SOP-HSE-01', 'sop_name' => 'Emergency']);
        $hrd = Sop::factory()->create(['sop_code' => 'SOP-HRD-01', 'sop_name' => 'Recruitment']);

        Record::factory()->create([
            'form_id' => $this->formWithBlank($hse, 'F-HSE-01.01', 'Drill Log')->id,
            'title' => 'Laporan kebakaran',
        ]);
        Record::factory()->create([
            'form_id' => $this->formWithBlank($hrd, 'F-HRD-01.01', 'Manpower Request')->id,
            'title' => 'Laporan rekrutmen',
        ]);

        $this->actingAs($this->admin())
            ->get(route('sops.index', ['q' => 'Laporan', 'sop' => 'SOP-HSE-01']))
            ->assertOk()
            ->assertSee('Laporan kebakaran')
            ->assertDontSee('Laporan rekrutmen');
    }

    /**
     * A Kategori posted by someone who is not offered one resolves to no codes,
     * and no codes must match nothing rather than everything.
     */
    public function test_a_kategori_from_a_department_matches_nothing(): void
    {
        $sop = Sop::factory()->create(['sop_code' => 'SOP-HSE-01']);
        Record::factory()->create([
            'form_id' => $this->formWithBlank($sop, 'F-HSE-01.01', 'Drill Log')->id,
            'title' => 'Laporan inspeksi',
        ]);

        $this->actingAs($this->member(['SOP-HSE-01'], 'hse'))
            ->get(route('sops.index', ['kategori' => 'Hse']))
            ->assertOk()
            ->assertDontSee('Laporan inspeksi');
    }

    /** The header bar came out on 2026-08-26; this box replaced it. */
    public function test_the_navigation_bar_carries_no_search_box(): void
    {
        $this->actingAs($this->admin())
            ->get(route('sops.index'))
            ->assertOk()
            ->assertDontSee('Cari dokumen, formulir, SOP', false)
            ->assertDontSee(route('search'), false);
    }

    public function test_a_submitted_term_comes_back_in_the_box(): void
    {
        $this->actingAs($this->admin())
            ->get(route('sops.index', ['q' => 'Attendance']))
            ->assertOk()
            ->assertSee('value="Attendance"', false);
    }

    public function test_every_form_is_listed_with_its_blank(): void
    {
        $sop = Sop::factory()->create(['sop_code' => 'SOP-HRD-03', 'sop_name' => 'Training']);
        $this->formWithBlank($sop, 'F-HRD-03.02', 'Attendance Form', 'attendance.docx');

        $this->actingAs($this->admin())
            ->get(route('sops.index'))
            ->assertOk()
            ->assertSee('F-HRD-03.02/Rev.0')
            ->assertSee('Attendance Form')
            ->assertSee('attendance.docx')
            ->assertSee('Training');
    }

    public function test_a_form_without_a_blank_is_still_listed(): void
    {
        $sop = Sop::factory()->create();
        $this->formWithBlank($sop, 'F-NONE-01.01', 'Form With No Blank');

        $this->actingAs($this->admin())
            ->get(route('sops.index'))
            ->assertOk()
            ->assertSee('Form With No Blank')
            ->assertSee('Tidak ada');
    }

    public function test_the_blank_can_be_downloaded_straight_from_the_master_list(): void
    {
        $sop = Sop::factory()->create();
        $form = $this->formWithBlank($sop, 'F-DL-01.01', 'Downloadable', 'blank.docx');
        $template = $form->currentTemplate;

        $this->actingAs($this->admin())
            ->get(route('sops.index'))
            ->assertOk()
            ->assertSee(route('templates.download', $template), false);
    }

    /** Each revision is its own row, with its own blank. */
    public function test_two_revisions_of_one_form_get_a_row_each(): void
    {
        $sop = Sop::factory()->create();

        foreach (['Rev.0' => 'old.docx', 'Rev.1' => 'new.docx'] as $revision => $blank) {
            $form = Form::factory()->create([
                'sop_id' => $sop->id,
                'form_code' => 'F-REV-01.01',
                'form_name' => 'Reissued Form',
                'current_revision' => $revision,
            ]);
            FormTemplate::factory()->create(['form_id' => $form->id, 'original_filename' => $blank]);
        }

        $this->actingAs($this->admin())
            ->get(route('sops.index'))
            ->assertOk()
            ->assertSee('F-REV-01.01/Rev.0')
            ->assertSee('F-REV-01.01/Rev.1')
            ->assertSee('old.docx')
            ->assertSee('new.docx');
    }

    /**
     * The one that matters. Filtering is client side, so anything rendered is
     * readable in the page source whatever the user types.
     */
    public function test_a_department_never_receives_another_departments_rows(): void
    {
        $mine = Sop::factory()->create(['sop_code' => 'SOP-ABMS-01', 'sop_name' => 'Due Diligence']);
        $theirs = Sop::factory()->create(['sop_code' => 'SOP-HSE-01', 'sop_name' => 'Emergency Preparedness']);

        $this->formWithBlank($mine, 'F-ABMS-01.01', 'Screening Checklist', 'screening.docx');
        $this->formWithBlank($theirs, 'F-HSE-01.04', 'Near Miss Form', 'near-miss.docx');

        $this->actingAs($this->member(['SOP-ABMS-01']))
            ->get(route('sops.index'))
            ->assertOk()
            ->assertSee('Screening Checklist')
            ->assertSee('screening.docx')
            ->assertDontSee('Near Miss Form')
            ->assertDontSee('near-miss.docx')
            ->assertDontSee('F-HSE-01.04');
    }

    public function test_the_payload_is_flattened_from_the_visible_sops(): void
    {
        $mine = Sop::factory()->create(['sop_code' => 'SOP-ABMS-01']);
        $theirs = Sop::factory()->create(['sop_code' => 'SOP-HSE-01']);

        $this->formWithBlank($mine, 'F-ABMS-01.01', 'Mine');
        $this->formWithBlank($theirs, 'F-HSE-01.04', 'Theirs');

        $forms = $this->actingAs($this->member(['SOP-ABMS-01']))
            ->get(route('sops.index'))
            ->assertOk()
            ->viewData('forms');

        $this->assertSame(['F-ABMS-01.01'], $forms->pluck('form_code')->all());
    }

    public function test_a_user_with_no_role_receives_no_rows(): void
    {
        $sop = Sop::factory()->create();
        $this->formWithBlank($sop, 'F-SEC-01.01', 'Secret Form', 'secret.docx');

        $this->actingAs($this->member([]))
            ->get(route('sops.index'))
            ->assertOk()
            ->assertDontSee('Secret Form')
            ->assertDontSee('secret.docx');
    }

    public function test_an_archive_with_no_forms_says_so(): void
    {
        Sop::factory()->create();

        $this->actingAs($this->admin())
            ->get(route('sops.index'))
            ->assertOk()
            ->assertSee('Belum ada formulir di Master List.');
    }

    /** Each row carries the haystack the browser filters on. */
    public function test_each_row_carries_a_searchable_haystack(): void
    {
        $sop = Sop::factory()->create(['sop_code' => 'SOP-HRD-03', 'sop_name' => 'Training']);
        $this->formWithBlank($sop, 'F-HRD-03.02', 'Attendance Form', 'kehadiran.docx');

        $html = $this->actingAs($this->admin())->get(route('sops.index'))->getContent();

        // The SOP rows carry a haystack of their own and are rendered above
        // these, so the row is picked out by the marker that says which block
        // owns it rather than by being the first on the page.
        preg_match('/data-row="form"[^>]*data-hay="([^"]*)"/s', $html, $match);

        $this->assertNotEmpty($match, 'no data-hay attribute rendered');

        foreach (['f-hrd-03.02/rev.0', 'attendance form', 'sop-hrd-03', 'training', 'kehadiran.docx'] as $needle) {
            $this->assertStringContainsString($needle, $match[1]);
        }

        // The two filters are equality questions and read their own attributes;
        // only the free-text half reads the haystack above.
        $this->assertStringContainsString('data-sop="SOP-HRD-03"', $html);
    }

    /**
     * The master list's own rows joined the search on 2026-08-29.
     *
     * Until then the SOP table was swapped out whole while the box had a query,
     * so a term naming an SOP answered with the forms beneath it and never with
     * the row itself — and an SOP holding no forms could not be found at all.
     * The rows now carry the same three attributes the form rows do and hide one
     * at a time against the same store.
     *
     * No forms here on purpose: it is the case the old screen could not answer,
     * and it leaves the SOP row as the only haystack on the page.
     */
    public function test_the_master_list_rows_are_searchable_themselves(): void
    {
        $sop = Sop::factory()->create(['sop_code' => 'SOP-HRD-03', 'sop_name' => 'Training']);
        SopDocument::factory()->for($sop, 'sop')->create(['original_filename' => 'prosedur-training.pdf']);

        $html = $this->actingAs($this->admin())->get(route('sops.index'))->getContent();

        $this->assertStringContainsString('sopTable()', $html);

        preg_match('/data-row="sop"[^>]*data-hay="([^"]*)"/s', $html, $match);

        $this->assertNotEmpty($match, 'the SOP row carries no haystack');

        foreach (['sop-hrd-03', 'training', 'prosedur-training.pdf'] as $needle) {
            $this->assertStringContainsString($needle, $match[1]);
        }

        // The table narrows in place now, so nothing on the page hides it
        // wholesale the moment the box is given something.
        $this->assertStringNotContainsString('! $store.finder.active', $html);
    }

    /**
     * The three blocks answer in the order the screen reads: the master list
     * first, the forms it reached under it, the uploads last. The SOP table used
     * to be last of the three, below both.
     */
    public function test_the_master_list_is_rendered_above_the_form_rows(): void
    {
        $sop = Sop::factory()->create(['sop_code' => 'SOP-HRD-03']);
        $this->formWithBlank($sop, 'F-HRD-03.02', 'Attendance Form');

        $html = $this->actingAs($this->admin())->get(route('sops.index'))->getContent();

        $this->assertLessThan(
            strpos($html, 'data-row="form"'),
            strpos($html, 'data-row="sop"'),
            'the SOP rows must render above the form rows'
        );

        // And the uploads keep the bottom of the three. Matched on the swap
        // target, not the heading: "Unggahan" is a nav label as well.
        $this->assertLessThan(strpos($html, 'x-ref="records"'), strpos($html, 'data-row="form"'));
    }

    /** Kode SOP and Kategori narrow the master list too, not just the forms. */
    public function test_the_filters_reach_the_master_list_rows(): void
    {
        Sop::factory()->create(['sop_code' => 'SOP-HRD-03']);
        $this->member(['SOP-HRD-03'], 'hrd');

        $html = $this->actingAs($this->admin())->get(route('sops.index'))->getContent();

        $this->assertStringContainsString('data-sop="SOP-HRD-03"', $html);
        $this->assertStringContainsString('data-kategori="Hrd"', $html);
    }

    /**
     * The uploads half, which the box took over from the header bar on
     * 2026-08-26. Server side and paginated, unlike the form rows above it: the
     * archive is budgeted at 30,000 files (SPEC.md §5).
     */
    public function test_a_submitted_term_finds_an_uploaded_record(): void
    {
        $sop = Sop::factory()->create(['sop_code' => 'SOP-HRD-03', 'sop_name' => 'Training']);
        $form = $this->formWithBlank($sop, 'F-HRD-03.02', 'Attendance Form');

        Record::factory()->create([
            'form_id' => $form->id,
            'title' => 'Induction session March',
            'original_filename' => 'absensi-induksi.pdf',
        ]);

        $this->actingAs($this->admin())
            ->get(route('sops.index', ['q' => 'Induction']))
            ->assertOk()
            ->assertSee('Induction session March');
    }

    public function test_an_upload_is_found_by_its_filename(): void
    {
        $sop = Sop::factory()->create(['sop_code' => 'SOP-HRD-03']);
        $form = $this->formWithBlank($sop, 'F-HRD-03.02', 'Attendance Form');

        Record::factory()->create([
            'form_id' => $form->id,
            'title' => 'Induction session March',
            'original_filename' => 'absensi-induksi.pdf',
        ]);

        $this->actingAs($this->admin())
            ->get(route('sops.index', ['q' => 'absensi-induksi']))
            ->assertOk()
            ->assertSee('Induction session March');
    }

    /** Nothing is fetched until something is typed. */
    public function test_no_uploads_are_listed_without_a_term_or_a_filter(): void
    {
        $response = $this->actingAs($this->admin())->get(route('sops.index'))->assertOk();

        $this->assertSame('', $response->viewData('term'));
        $this->assertFalse($response->viewData('asked'));
        $this->assertCount(0, $response->viewData('records'));
    }

    /**
     * The live search: ?fragment=1 answers the uploads half on its own, and the
     * box swaps it in as you type without a reload (2026-08-26).
     *
     * It is a partial, not a page — nothing above it comes back, or every
     * keystroke would repaint the master list into the middle of itself.
     */
    public function test_the_fragment_returns_the_uploads_half_alone(): void
    {
        $sop = Sop::factory()->create(['sop_code' => 'SOP-HRD-03', 'sop_name' => 'Training']);
        $form = $this->formWithBlank($sop, 'F-HRD-03.02', 'Attendance Form');

        Record::factory()->create(['form_id' => $form->id, 'title' => 'Induction session March']);

        $this->actingAs($this->admin())
            ->get(route('sops.index', ['q' => 'Induction', 'fragment' => 1]))
            ->assertOk()
            ->assertSee('Induction session March')
            ->assertDontSee('Kode SOP')
            ->assertDontSee('Kode Formulir');
    }

    /**
     * The load-bearing one. The fragment is a second URL that emits record
     * markup, so visibleTo() has to hold on it exactly as it does on the page.
     */
    public function test_the_fragment_never_returns_another_departments_uploads(): void
    {
        $mine = Sop::factory()->create(['sop_code' => 'SOP-HSE-01']);
        $theirs = Sop::factory()->create(['sop_code' => 'SOP-PRC-01']);

        Record::factory()->create([
            'form_id' => $this->formWithBlank($mine, 'F-HSE-01.01', 'Inspeksi')->id,
            'title' => 'Laporan inspeksi',
        ]);
        Record::factory()->create([
            'form_id' => $this->formWithBlank($theirs, 'F-PRC-01.01', 'Pesanan')->id,
            'title' => 'Laporan pembelian',
        ]);

        $this->actingAs($this->member(['SOP-HSE-01'], 'hse'))
            ->get(route('sops.index', ['q' => 'Laporan', 'fragment' => 1]))
            ->assertOk()
            ->assertSee('Laporan inspeksi')
            ->assertDontSee('Laporan pembelian');
    }

    /**
     * Kategori stays admin-only on the fragment path too.
     *
     * The role is named 'accounting' and its SOP is not: the term reaches this
     * record through the grant matrix or not at all, which is the only way to
     * tell the kategori path apart from a plain code match.
     */
    public function test_the_fragment_answers_a_category_only_for_an_admin(): void
    {
        $sop = Sop::factory()->create(['sop_code' => 'SOP-HSE-01', 'sop_name' => 'Emergency']);
        $form = $this->formWithBlank($sop, 'F-HSE-01.01', 'Inspeksi');
        Record::factory()->create(['form_id' => $form->id, 'title' => 'Laporan inspeksi']);

        $member = $this->member(['SOP-HSE-01'], 'accounting');

        $this->actingAs($this->admin())
            ->get(route('sops.index', ['kategori' => 'Accounting', 'fragment' => 1]))
            ->assertOk()
            ->assertSee('Laporan inspeksi');

        $this->actingAs($member)
            ->get(route('sops.index', ['kategori' => 'Accounting', 'fragment' => 1]))
            ->assertOk()
            ->assertDontSee('Laporan inspeksi');
    }

    /**
     * Page links carry the term and nothing else. Were ?fragment=1 to survive
     * into them, following one from the swapped-in markup would put the bare
     * partial in the browser as if it were a page.
     */
    public function test_pagination_links_keep_the_term_and_drop_the_fragment_flag(): void
    {
        $sop = Sop::factory()->create(['sop_code' => 'SOP-HRD-03']);
        $form = $this->formWithBlank($sop, 'F-HRD-03.02', 'Attendance Form');

        Record::factory()->count(30)->create(['form_id' => $form->id, 'title' => 'Induction session']);

        $content = $this->actingAs($this->admin())
            ->get(route('sops.index', ['q' => 'Induction', 'fragment' => 1]))
            ->assertOk()
            ->assertSee('page=2')
            ->getContent();

        $this->assertStringNotContainsString('fragment', $content);
    }

    /**
     * Kategori is a role name, so picking one has to reach the uploads under
     * every SOP that role was granted — the Kategori column made the name
     * visible, and the filter makes it a question.
     *
     * Named 'accounting' where its SOP is not, so the record reaches the page
     * through the grant matrix or not at all: an 'hse' role over SOP-HSE-01
     * would answer here even if the filter did nothing.
     */
    public function test_an_admin_finds_a_form_and_its_uploads_by_category(): void
    {
        $hse = Sop::factory()->create(['sop_code' => 'SOP-HSE-01', 'sop_name' => 'Emergency']);
        $prc = Sop::factory()->create(['sop_code' => 'SOP-PRC-01', 'sop_name' => 'Purchasing']);

        Record::factory()->create([
            'form_id' => $this->formWithBlank($hse, 'F-HSE-01.01', 'Drill Log')->id,
            'title' => 'Fire drill June',
        ]);
        Record::factory()->create([
            'form_id' => $this->formWithBlank($prc, 'F-PRC-01.01', 'Pesanan')->id,
            'title' => 'Pesanan Juni',
        ]);

        $this->member(['SOP-HSE-01'], 'accounting');

        $response = $this->actingAs($this->admin())
            ->get(route('sops.index', ['kategori' => 'Accounting']))
            ->assertOk()
            ->assertSee('Fire drill June')
            ->assertDontSee('Pesanan Juni');

        // The form row is filtered in the browser, so what the server owes it is
        // the role name on the row the filter reads.
        $this->assertStringContainsString('data-kategori="Accounting"', $response->getContent());
    }

    /**
     * The mirror of the column test: a role name is a grant-matrix fact, and a
     * non-admin's page must not carry one — not in a cell, not in a haystack.
     */
    public function test_a_category_never_reaches_a_non_admins_haystack(): void
    {
        $sop = Sop::factory()->create(['sop_code' => 'SOP-HSE-01', 'sop_name' => 'Emergency']);
        $this->formWithBlank($sop, 'F-HSE-01.01', 'Drill Log');
        $user = $this->member(['SOP-HSE-01'], 'accounting');

        // Searched on the form, not on the role name: the term itself is echoed
        // back into the box, and would answer for its own presence.
        $response = $this->actingAs($user)->get(route('sops.index', ['q' => 'Drill']))->assertOk();

        $this->assertNull($response->viewData('categories'));
        $this->assertStringNotContainsString('accounting', strtolower($response->getContent()));
    }

    /**
     * /search stays records-only. It lost its bar on 2026-08-26 and answers by
     * URL alone now, but a form with no upload behind it is still not a record
     * and must not appear there — SPEC.md Q20 is unchanged.
     */
    public function test_the_record_search_never_returns_a_form(): void
    {
        $sop = Sop::factory()->create();
        $this->formWithBlank($sop, 'F-ONLY-01.01', 'Blank Only Form', 'only.docx');

        $results = $this->actingAs($this->admin())
            ->get(route('search', ['q' => 'Blank Only Form']))
            ->assertOk()
            ->viewData('results');

        $this->assertCount(0, $results);
    }
}
