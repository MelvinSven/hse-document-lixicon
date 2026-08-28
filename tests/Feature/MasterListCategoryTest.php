<?php

namespace Tests\Feature;

use App\Models\Sop;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The Kategori column: which roles each SOP code is granted to, on the master
 * list, for the Admin only.
 *
 * The second half is the half worth pinning. A full-access role passes
 * can('create', Sop::class) through the Gate::before, so the column must not
 * hang off that check — HRD reaches every document but not the grant matrix.
 */
class MasterListCategoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_admin_sees_the_granted_roles_for_each_sop(): void
    {
        Sop::factory()->create(['sop_code' => 'SOP-HSE-01', 'current_revision' => 'Rev.0']);
        $this->member(['SOP-HSE-01'], 'hse');
        $this->member(['SOP-HSE-01'], 'project');

        $this->actingAs($this->admin())
            ->get(route('sops.index'))
            ->assertOk()
            ->assertSee('Kategori')
            ->assertSee('Hse')
            ->assertSee('Project');
    }

    public function test_the_same_roles_show_on_every_revision_of_one_code(): void
    {
        Sop::factory()->create(['sop_code' => 'SOP-HSE-01', 'current_revision' => 'Rev.0']);
        Sop::factory()->create(['sop_code' => 'SOP-HSE-01', 'current_revision' => 'Rev.1']);
        $this->member(['SOP-HSE-01'], 'hse');

        $response = $this->actingAs($this->admin())->get(route('sops.index'))->assertOk();

        // Counted on the chip, not on the bare name: the Kategori filter
        // beside the search box lists every role once as an <option>, and a
        // plain '>Hse<' would count that too.
        $this->assertSame(2, substr_count($response->getContent(), '>Hse</span>'));
    }

    public function test_an_ungranted_sop_shows_a_dash(): void
    {
        Sop::factory()->create(['sop_code' => 'SOP-DOC-01', 'current_revision' => 'Rev.0']);

        $this->actingAs($this->admin())
            ->get(route('sops.index'))
            ->assertOk()
            ->assertSee('&mdash;', false);
    }

    public function test_a_full_access_role_does_not_see_the_column(): void
    {
        Sop::factory()->create(['sop_code' => 'SOP-HSE-01', 'current_revision' => 'Rev.0']);
        $this->member(['SOP-HSE-01'], 'hse');

        $this->actingAs($this->fullAccessMember())
            ->get(route('sops.index'))
            ->assertOk()
            ->assertDontSee('Kategori');
    }

    public function test_a_department_role_does_not_see_the_column(): void
    {
        Sop::factory()->create(['sop_code' => 'SOP-HSE-01', 'current_revision' => 'Rev.0']);

        $this->actingAs($this->member(['SOP-HSE-01'], 'hse'))
            ->get(route('sops.index'))
            ->assertOk()
            ->assertDontSee('Kategori');
    }
}
