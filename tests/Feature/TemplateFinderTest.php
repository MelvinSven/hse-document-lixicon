<?php

namespace Tests\Feature;

use App\Models\Form;
use App\Models\FormTemplate;
use App\Models\Sop;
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
            ->assertSee('Cari formulir atau formulir kosong', false)
            ->assertSee('templateFinder()', false);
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

        preg_match('/data-hay="([^"]*)"/', $html, $match);

        $this->assertNotEmpty($match, 'no data-hay attribute rendered');

        foreach (['f-hrd-03.02/rev.0', 'attendance form', 'sop-hrd-03', 'training', 'kehadiran.docx'] as $needle) {
            $this->assertStringContainsString($needle, $match[1]);
        }
    }

    /** The header search stays records-only — SPEC.md Q20 is unchanged. */
    public function test_the_finder_does_not_change_the_header_search(): void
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
