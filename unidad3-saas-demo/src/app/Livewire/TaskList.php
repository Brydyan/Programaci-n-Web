<?php

namespace App\Livewire;

use App\Models\Project;
use App\Models\User;
use Illuminate\Validation\Rule;
use Livewire\Component;

class TaskList extends Component
{
    public Project $project;

    public string $title = '';

    public ?int $editingId = null;

    public string $editingTitle = '';

    public ?int $editingAssignedTo = null;

    public string $editingDueDate = '';

    public string $editingPriority = 'medium';

    public function addTask(): void
    {
        $this->validate([
            'title' => ['required', 'string', 'max:255'],
        ]);

        $this->project->tasks()->create([
            'title' => $this->title,
            'user_id' => auth()->id(),
        ]);

        $this->reset('title');
        $this->dispatch('toast', message: __('Task added.'), type: 'success');
    }

    public function startEdit(int $taskId): void
    {
        $task = $this->project->tasks()->findOrFail($taskId);

        $this->editingId = $task->id;
        $this->editingTitle = $task->title;
        $this->editingAssignedTo = $task->assigned_to;
        $this->editingDueDate = $task->due_date?->format('Y-m-d') ?? '';
        $this->editingPriority = $task->priority ?? 'medium';
    }

    public function saveEdit(): void
    {
        $data = $this->validate([
            'editingTitle' => ['required', 'string', 'max:255'],
            'editingAssignedTo' => [
                'nullable',
                'integer',
                Rule::exists('users', 'id')->where('tenant_id', $this->project->tenant_id),
            ],
            'editingDueDate' => ['nullable', 'date'],
            'editingPriority' => ['required', Rule::in(['low', 'medium', 'high'])],
        ]);

        $this->project->tasks()->findOrFail($this->editingId)
            ->update([
                'title' => $data['editingTitle'],
                'assigned_to' => $data['editingAssignedTo'] ?? null,
                'due_date' => $data['editingDueDate'] ?: null,
                'priority' => $data['editingPriority'],
            ]);

        $this->reset('editingId', 'editingTitle', 'editingAssignedTo', 'editingDueDate', 'editingPriority');
        $this->dispatch('toast', message: __('Task updated.'), type: 'success');
    }

    public function cancelEdit(): void
    {
        $this->reset('editingId', 'editingTitle', 'editingAssignedTo', 'editingDueDate', 'editingPriority');
    }

    public function toggle(int $taskId): void
    {
        $task = $this->project->tasks()->findOrFail($taskId);
        $task->update(['is_done' => ! $task->is_done]);
    }

    public function deleteTask(int $taskId): void
    {
        $this->project->tasks()->findOrFail($taskId)->delete();
        $this->dispatch('toast', message: __('Task deleted.'), type: 'success');
    }

    public function render()
    {
        return view('livewire.task-list', [
            'tasks' => $this->project->tasks()->with(['user', 'assignedUser'])->get(),
            'tenantUsers' => User::query()->where('tenant_id', $this->project->tenant_id)->orderBy('name')->get(),
        ]);
    }
}
