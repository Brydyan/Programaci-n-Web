<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Support\Csv;
use App\Tenancy\TenantManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProjectController extends Controller
{
    public function index(TenantManager $tenancy): View
    {
        // EnsureTenantContext already guarantees a resolved tenant on this
        // route (it redirects or 404s otherwise), so no manual null check.
        $tenant = $tenancy->tenant();

        $projects = Project::with(['tasks.user'])->latest()->get();

        return view('projects.index', [
            'tenant' => $tenant,
            'projects' => $projects,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
        ]);

        // tenant_id se asigna automáticamente vía BelongsToTenant
        Project::create($data);

        return back()->with('status', __('Project created.'));
    }

    public function update(Request $request, Project $project): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
        ]);

        $project->update($data);

        return back()->with('status', __('Project updated.'));
    }

    public function destroy(Project $project): RedirectResponse
    {
        abort_if(! auth()->user()->isOwner(), 403);

        // Las tareas se eliminan en cascada (tasks.project_id FK cascadeOnDelete)
        $project->delete();

        return back()->with('status', __('Project and its tasks were deleted.'));
    }

    /**
     * Stream projects with one row per task (projects without tasks get one row).
     */
    public function export(): StreamedResponse
    {
        $projects = Project::with(['tasks.assignedUser'])->orderBy('name')->get();
        $filename = 'projects-'.now()->toDateString().'.csv';

        return response()->streamDownload(function () use ($projects): void {
            $out = fopen('php://output', 'w');

            fputcsv($out, [
                'project_name', 'project_description', 'task_title', 'task_priority',
                'is_done', 'assigned_to_name', 'due_date', 'created_at',
            ]);

            foreach ($projects as $project) {
                if ($project->tasks->isEmpty()) {
                    fputcsv($out, [
                        Csv::safe($project->name), Csv::safe($project->description),
                        '', '', '', '', '', $project->created_at?->toIso8601String(),
                    ]);

                    continue;
                }

                foreach ($project->tasks as $task) {
                    fputcsv($out, [
                        Csv::safe($project->name),
                        Csv::safe($project->description),
                        Csv::safe($task->title),
                        $task->priority,
                        $task->is_done ? '1' : '0',
                        Csv::safe($task->assignedUser?->name),
                        $task->due_date?->format('Y-m-d') ?? '',
                        $task->created_at?->toIso8601String(),
                    ]);
                }
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv']);
    }
}
