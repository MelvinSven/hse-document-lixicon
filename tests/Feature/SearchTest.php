<?php

namespace Tests\Feature;

use App\Models\Form;
use App\Models\Record;
use App\Models\Sop;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Metadata search only. Scans carry no text layer, so nothing here reaches
 * inside the files — SPEC.md §4.
 */
class SearchTest extends TestCase
{
    use RefreshDatabase;

    private Record $record;

    protected function setUp(): void
    {
        parent::setUp();

        $sop = Sop::factory()->create([
            'sop_code' => 'SOP-HRD-03',
            'sop_name' => 'Training',
            'current_revision' => 'Rev.1',
        ]);

        $form = Form::factory()->create([
            'sop_id' => $sop->id,
            'form_code' => 'F-HRD-03.02',
            'form_name' => 'Attendance Form',
        ]);

        $this->record = Record::factory()->create([
            'form_id' => $form->id,
            'title' => 'Induction session March',
            'record_date' => '2026-03-04',
            'template_revision' => 'Rev.7',
        ]);

        Record::factory()->create(['title' => 'Unrelated paperwork']);
    }

    private function search(string $term)
    {
        return $this->actingAs($this->admin())->get(route('search', ['q' => $term]))->assertOk();
    }

    public function test_an_empty_term_returns_nothing_and_does_not_query(): void
    {
        $response = $this->actingAs($this->admin())->get(route('search'))->assertOk();

        $this->assertCount(0, $response->viewData('results'));
        $this->assertSame('', $response->viewData('term'));
    }

    public function test_a_record_is_found_by_title(): void
    {
        $this->search('Induction')
            ->assertSee('Induction session March')
            ->assertDontSee('Unrelated paperwork');
    }

    public function test_a_record_is_found_by_a_partial_title(): void
    {
        $this->search('sess')->assertSee('Induction session March');
    }

    public function test_a_record_is_found_by_form_code(): void
    {
        $this->search('F-HRD-03.02')->assertSee('Induction session March');
    }

    public function test_a_record_is_found_by_form_name(): void
    {
        $this->search('Attendance')->assertSee('Induction session March');
    }

    public function test_a_record_is_found_by_sop_code(): void
    {
        $this->search('SOP-HRD-03')->assertSee('Induction session March');
    }

    public function test_a_record_is_found_by_sop_name(): void
    {
        $this->search('Training')->assertSee('Induction session March');
    }

    public function test_a_record_is_found_by_its_template_revision(): void
    {
        $this->search('Rev.7')->assertSee('Induction session March');
    }

    public function test_a_record_is_found_by_record_date(): void
    {
        $this->search('2026-03-04')->assertSee('Induction session March');
    }

    public function test_a_term_matching_nothing_says_so(): void
    {
        $this->search('nothing-matches-this')->assertSee('0 hasil');
    }

    public function test_the_search_is_case_insensitive(): void
    {
        $this->search('INDUCTION')->assertSee('Induction session March');
    }

    /** The name the scan was uploaded under, added 2026-08-26. */
    public function test_a_record_is_found_by_its_uploaded_filename(): void
    {
        $this->record->update(['original_filename' => 'absensi-induksi-maret.pdf']);

        $this->search('absensi-induksi')->assertSee('Induction session March');
    }

    /**
     * No OCR — the PDF's contents are not reachable. The metadata around a scan
     * is searchable; a phrase that only exists on the page inside it is not.
     */
    public function test_the_search_does_not_reach_inside_the_pdf(): void
    {
        $response = $this->search('tanda tangan direktur');

        $this->assertCount(0, $response->viewData('results'));
    }

    /**
     * The header search bar came out on 2026-08-26 and this page is now reached
     * by URL alone, so the term lives in the query string rather than in a box.
     * The master list's finder is where a term is typed — see
     * TemplateFinderTest.
     */
    public function test_the_term_survives_into_the_view(): void
    {
        $this->assertSame('Induction', $this->search('Induction')->viewData('term'));
    }
}
