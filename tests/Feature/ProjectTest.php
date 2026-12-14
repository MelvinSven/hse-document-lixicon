<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The projects table and the posting of HSE accounts to one (2026-12-11),
 * plus the grouped navigation that shipped beside it.
 */
class ProjectTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_admin_manages_projects(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->get(route('admin.projects.index'))->assertOk()->assertSee('Belum ada proyek.');
        $this->actingAs($admin)->get(route('admin.projects.create'))->assertOk();

        $this->actingAs($admin)
            ->post(route('admin.projects.store'), ['name' => 'Proyek Cikarang'])
            ->assertRedirect(route('admin.projects.index'));
        $project = Project::sole();

        $this->actingAs($admin)
            ->post(route('admin.projects.store'), ['name' => 'Proyek Cikarang'])
            ->assertSessionHasErrors('name');

        $this->actingAs($admin)->get(route('admin.projects.edit', $project))->assertOk()->assertSee('Proyek Cikarang');
        $this->actingAs($admin)
            ->put(route('admin.projects.update', $project), ['name' => 'Proyek Karawang'])
            ->assertRedirect(route('admin.projects.index'));
        $this->assertSame('Proyek Karawang', $project->fresh()->name);

        $this->actingAs($admin)
            ->delete(route('admin.projects.destroy', $project))
            ->assertRedirect(route('admin.projects.index'));
        $this->assertModelMissing($project);
    }

    public function test_only_an_admin_reaches_projects(): void
    {
        $project = Project::create(['name' => 'Proyek A']);

        foreach ([$this->fullAccessMember(), $this->member([], 'hse')] as $user) {
            $this->actingAs($user)->get(route('admin.projects.index'))->assertForbidden();
            $this->actingAs($user)->post(route('admin.projects.store'), ['name' => 'X'])->assertForbidden();
            $this->actingAs($user)->delete(route('admin.projects.destroy', $project))->assertForbidden();
        }

        $this->assertModelExists($project);
    }

    public function test_an_hse_account_is_assigned_to_a_project_and_keeps_it_when_the_project_goes(): void
    {
        $admin = $this->admin();
        $hse = $this->member([], 'hse');
        $project = Project::create(['name' => 'Proyek Cikarang']);

        $this->actingAs($admin)->put(route('admin.users.update', $hse), [
            'name' => $hse->name,
            'username' => $hse->username,
            'role_id' => $hse->role_id,
            'project_id' => $project->id,
        ])->assertRedirect(route('admin.users.index'));

        $this->assertTrue($hse->fresh()->project->is($project));
        $this->actingAs($admin)->get(route('admin.users.index'))->assertSee('Proyek Cikarang');
        $this->actingAs($admin)->get(route('admin.projects.index'))->assertSee($hse->username);

        $project->delete();

        $this->assertNull($hse->fresh()->project_id);
    }

    public function test_an_unknown_project_is_refused(): void
    {
        $this->actingAs($this->admin())->post(route('admin.users.store'), [
            'name' => 'HSE Site',
            'username' => 'hse-site',
            'role_id' => $this->member([], 'hse')->role_id,
            'project_id' => 999,
            'password' => 'password123',
        ])->assertSessionHasErrors('project_id');

        $this->assertNull(User::firstWhere('username', 'hse-site'));
    }

    public function test_the_navigation_groups_documents_and_operations(): void
    {
        $this->actingAs($this->admin())->get(route('dashboard'))
            ->assertOk()
            ->assertSeeInOrder(['ISO Documents', 'Master List', 'Unggahan', 'HSE Operations', 'Video', 'Foto']);
    }

    /** Projects is its own page, linked from the navigation under Peran, not from Pengguna. */
    public function test_projects_has_its_own_navigation_link_under_peran(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->get(route('admin.projects.index'))
            ->assertOk()
            ->assertSeeInOrder(['Pengguna', 'Peran', 'Proyek'])
            ->assertSee('bg-project-600', false);

        // Sidebar and small-screen menu only: no Proyek button on Pengguna.
        $users = $this->actingAs($admin)->get(route('admin.users.index'))->assertOk()->getContent();
        $this->assertSame(2, substr_count($users, 'href="'.route('admin.projects.index').'"'));

        $this->actingAs($this->member([], 'hse'))->get(route('dashboard'))
            ->assertDontSee(route('admin.projects.index'), false);
    }

    /** A role that may view neither gallery gets no empty HSE Operations heading. */
    public function test_an_empty_group_is_not_shown(): void
    {
        $member = $this->member([], 'hse');
        $member->role->update(['media_access' => []]);

        $this->actingAs($member)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('ISO Documents')
            ->assertDontSee('HSE Operations');
    }
}
