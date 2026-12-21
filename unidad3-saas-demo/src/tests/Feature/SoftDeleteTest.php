<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\Task;
use App\Models\Tenant;
use App\Models\User;
use App\Tenancy\TenantManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SoftDeleteTest extends TestCase
{
    use RefreshDatabase;

    private function makeTenantContext(string $name = 'Acme', string $slug = 'acme'): array
    {
        $tenant = Tenant::create(['name' => $name, 'slug' => $slug]);
        $user = User::factory()->create(['tenant_id' => $tenant->id, 'is_owner' => true]);
        app(TenantManager::class)->setTenant($tenant);
        $this->actingAs($user);

        return [$tenant, $user];
    }

    public function test_soft_deleted_projects_and_contacts_are_excluded_from_queries(): void
    {
        [$tenant] = $this->makeTenantContext();
        $project = Project::create(['name' => 'Alpha']);
        $contact = $tenant->contacts()->create(['name' => 'Ana']);

        $project->delete();
        $contact->delete();

        $this->assertSame(0, Project::count());
        $this->assertSame(0, $tenant->contacts()->count());
        $this->assertSoftDeleted('projects', ['id' => $project->id]);
        $this->assertSoftDeleted('contacts', ['id' => $contact->id]);
    }

    public function test_deleting_a_project_soft_deletes_its_tasks(): void
    {
        [, $user] = $this->makeTenantContext();
        $project = Project::create(['name' => 'Alpha']);
        $task = $project->tasks()->create(['title' => 'Child', 'user_id' => $user->id]);

        $project->delete();

        $this->assertSoftDeleted('tasks', ['id' => $task->id]);
        $this->assertSame(0, Task::count());
    }

    public function test_tenant_scope_and_soft_deletes_stack(): void
    {
        [$acme] = $this->makeTenantContext();
        $globex = Tenant::create(['name' => 'Globex', 'slug' => 'globex']);

        Project::create(['name' => 'Acme alive']);
        Project::create(['name' => 'Acme deleted'])->delete();

        app(TenantManager::class)->setTenant($globex);
        Project::create(['name' => 'Globex alive']);

        app(TenantManager::class)->setTenant($acme);

        $this->assertSame(1, Project::count());
        $this->assertSame('Acme alive', Project::first()->name);
    }

    public function test_project_destroy_through_http_soft_deletes(): void
    {
        $this->makeTenantContext();
        $project = Project::create(['name' => 'Temp']);
        $task = $project->tasks()->create(['title' => 'Child', 'user_id' => auth()->id()]);

        $this->delete("/projects/{$project->id}")->assertRedirect();

        $this->assertSoftDeleted('projects', ['id' => $project->id]);
        $this->assertSoftDeleted('tasks', ['id' => $task->id]);
    }
}
