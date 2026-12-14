<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Project;
use App\Models\TbmTemplate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProjectController extends Controller
{
    public function index(): View
    {
        $projects = Project::with(['users' => fn ($query) => $query->orderBy('username')])
            ->orderBy('name')
            ->get();

        return view('admin.projects.index', compact('projects'));
    }

    public function create(): View
    {
        return view('admin.projects.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $project = Project::create($this->validated($request));
        ActivityLog::record('create', $project, "Menambah proyek {$project->name}");

        return redirect()->route('admin.projects.index')->with('status', "{$project->name} ditambahkan.");
    }

    public function edit(Project $project): View
    {
        return view('admin.projects.edit', compact('project'));
    }

    public function update(Request $request, Project $project): RedirectResponse
    {
        $project->update($this->validated($request, $project));
        ActivityLog::record('edit', $project, "Mengubah proyek {$project->name}");

        return redirect()->route('admin.projects.index')->with('status', "{$project->name} diperbarui.");
    }

    /**
     * Its accounts stay, unassigned (users.project_id nulls on delete). Its
     * TBM templates go with it, files first: the database cascade alone
     * would leave their logos and photos on disk.
     */
    public function destroy(Project $project): RedirectResponse
    {
        foreach (TbmTemplate::where('project_id', $project->id)->get() as $template) {
            if (! $template->deleteWithFiles()) {
                return redirect()->route('admin.projects.index')->withErrors('Proyek gagal dihapus. Silakan coba lagi.');
            }
        }
        $project->delete();

        return redirect()->route('admin.projects.index')->with('status', 'Proyek dihapus.');
    }

    private function validated(Request $request, ?Project $project = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('projects', 'name')->ignore($project)],
        ]);
    }
}
