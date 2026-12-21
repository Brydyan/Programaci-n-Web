<?php

namespace Tests\Feature;

use App\Livewire\TaskList;
use App\Models\Project;
use App\Models\Tenant;
use App\Models\User;
use App\Tenancy\TenantManager;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class TaskListTest extends TestCase
{
    use RefreshDatabase;

    private function makeProjectContext(): array
    {
        $tenant = Tenant::create(['name' => 'Acme', 'slug' => 'acme']);
        $user = User::factory()->create(['tenant_id' => $tenant->id]);
        app(TenantManager::class)->setTenant($tenant);
        $this->actingAs($user);
        $project = Project::create(['name' => 'Alpha']);

        return [$tenant, $user, $project];
    }

    public function test_add_task_creates_task_in_project(): void
    {
        [$tenant, $user, $project] = $this->makeProjectContext();

        Livewire::test(TaskList::class, ['project' => $project])
            ->set('title', 'Write docs')
            ->call('addTask')
            ->assertHasNoErrors()
            ->assertSet('title', '');

        $this->assertDatabaseHas('tasks', [
            'project_id' => $project->id,
            'title' => 'Write docs',
            'user_id' => $user->id,
            'tenant_id' => $tenant->id,
        ]);
    }

    public function test_add_task_validates_title(): void
    {
        [, , $project] = $this->makeProjectContext();

        Livewire::test(TaskList::class, ['project' => $project])
            ->set('title', '')
            ->call('addTask')
            ->assertHasErrors(['title' => 'required']);
    }

    public function test_toggle_flips_is_done(): void
    {
        [, $user, $project] = $this->makeProjectContext();
        $task = $project->tasks()->create(['title' => 'Toggle me', 'user_id' => $user->id]);

        Livewire::test(TaskList::class, ['project' => $project])
            ->call('toggle', $task->id);

        $this->assertTrue($task->fresh()->is_done);
    }

    public function test_save_edit_updates_title(): void
    {
        [, $user, $project] = $this->makeProjectContext();
        $task = $project->tasks()->create(['title' => 'Old title', 'user_id' => $user->id]);

        Livewire::test(TaskList::class, ['project' => $project])
            ->call('startEdit', $task->id)
            ->assertSet('editingId', $task->id)
            ->assertSet('editingTitle', 'Old title')
            ->set('editingTitle', 'New title')
            ->call('saveEdit')
            ->assertSet('editingId', null);

        $this->assertSame('New title', $task->fresh()->title);
    }

    public function test_delete_task_removes_it(): void
    {
        [, $user, $project] = $this->makeProjectContext();
        $task = $project->tasks()->create(['title' => 'Temp', 'user_id' => $user->id]);

        Livewire::test(TaskList::class, ['project' => $project])
            ->call('deleteTask', $task->id);

        $this->assertSoftDeleted('tasks', ['id' => $task->id]);
    }

    public function test_task_list_markup_exposes_accessibility_and_loading_state(): void
    {
        [, $user, $project] = $this->makeProjectContext();
        $task = $project->tasks()->create(['title' => 'A11y', 'user_id' => $user->id]);

        $html = Livewire::test(TaskList::class, ['project' => $project])->html();

        $this->assertStringContainsString('aria-pressed="false"', $html);
        $this->assertStringContainsString(__('Add task'), $html);
        $this->assertStringContainsString('wire:loading.attr="disabled"', $html);
        $this->assertStringContainsString('wire:target="addTask"', $html);

        $html = Livewire::test(TaskList::class, ['project' => $project])
            ->call('toggle', $task->id)
            ->html();
        $this->assertStringContainsString('aria-pressed="true"', $html);

        $html = Livewire::test(TaskList::class, ['project' => $project])
            ->call('startEdit', $task->id)
            ->html();
        $this->assertStringContainsString('wire:target="saveEdit"', $html);
    }

    public function test_task_actions_dispatch_toasts(): void
    {
        [, $user, $project] = $this->makeProjectContext();

        Livewire::test(TaskList::class, ['project' => $project])
            ->set('title', 'Toast task')
            ->call('addTask')
            ->assertDispatched('toast', message: 'Task added.', type: 'success');

        $task = $project->tasks()->where('title', 'Toast task')->firstOrFail();

        Livewire::test(TaskList::class, ['project' => $project])
            ->call('startEdit', $task->id)
            ->set('editingTitle', 'Toast task edited')
            ->call('saveEdit')
            ->assertDispatched('toast', message: 'Task updated.', type: 'success');

        Livewire::test(TaskList::class, ['project' => $project])
            ->call('deleteTask', $task->id)
            ->assertDispatched('toast', message: 'Task deleted.', type: 'success');
    }

    public function test_save_edit_persists_assignment_due_date_and_priority(): void
    {
        [, $user, $project] = $this->makeProjectContext();
        $task = $project->tasks()->create(['title' => 'Old', 'user_id' => $user->id]);

        Livewire::test(TaskList::class, ['project' => $project])
            ->call('startEdit', $task->id)
            ->assertSet('editingAssignedTo', null)
            ->assertSet('editingPriority', 'medium')
            ->set('editingAssignedTo', $user->id)
            ->set('editingDueDate', '2026-12-31')
            ->set('editingPriority', 'high')
            ->call('saveEdit')
            ->assertHasNoErrors();

        $task->refresh();
        $this->assertSame($user->id, $task->assigned_to);
        $this->assertSame('2026-12-31', $task->due_date->format('Y-m-d'));
        $this->assertSame('high', $task->priority);
    }

    public function test_save_edit_rejects_assigned_user_from_another_tenant(): void
    {
        [, $user, $project] = $this->makeProjectContext();
        $globex = Tenant::create(['name' => 'Globex', 'slug' => 'globex']);
        $foreign = User::factory()->create(['tenant_id' => $globex->id]);
        $task = $project->tasks()->create(['title' => 'Old', 'user_id' => $user->id]);

        Livewire::test(TaskList::class, ['project' => $project])
            ->call('startEdit', $task->id)
            ->set('editingAssignedTo', $foreign->id)
            ->call('saveEdit')
            ->assertHasErrors(['editingAssignedTo']);

        $this->assertNull($task->fresh()->assigned_to);
    }

    public function test_cannot_toggle_task_from_another_project(): void
    {
        [, $user, $project] = $this->makeProjectContext();
        $otherProject = Project::create(['name' => 'Other']);
        $foreignTask = $otherProject->tasks()->create(['title' => 'Foreign', 'user_id' => $user->id]);

        // Livewire routes exceptions through Laravel's handler; disable it so
        // the ModelNotFoundException from the scoped findOrFail propagates.
        $this->withoutExceptionHandling();

        try {
            Livewire::test(TaskList::class, ['project' => $project])
                ->call('toggle', $foreignTask->id);

            $this->fail('Expected ModelNotFoundException for a task outside the project.');
        } catch (ModelNotFoundException) {
            $this->assertFalse($foreignTask->fresh()->is_done);
        }
    }
}
