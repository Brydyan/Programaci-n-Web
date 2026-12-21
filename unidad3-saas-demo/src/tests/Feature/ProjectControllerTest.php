<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\Tenant;
use App\Models\User;
use App\Tenancy\TenantManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProjectControllerTest extends TestCase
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

    public function test_index_renders_projects_for_tenant_context(): void
    {
        [$tenant] = $this->makeTenantContext();
        Project::create(['name' => 'Alpha Project']);

        $this->get('/projects')
            ->assertOk()
            ->assertViewIs('projects.index')
            ->assertSee('Alpha Project');
    }

    public function test_index_redirects_to_tenant_subdomain_without_context(): void
    {
        $tenant = Tenant::create(['name' => 'Acme', 'slug' => 'acme']);
        $user = User::factory()->create(['tenant_id' => $tenant->id, 'is_owner' => true]);

        $this->actingAs($user)
            ->get('/projects')
            ->assertRedirect('http://acme.localhost/projects');
    }

    public function test_index_returns_400_for_json_without_context(): void
    {
        $tenant = Tenant::create(['name' => 'Acme', 'slug' => 'acme']);
        $user = User::factory()->create(['tenant_id' => $tenant->id, 'is_owner' => true]);

        $this->actingAs($user)
            ->getJson('/projects')
            ->assertStatus(400);
    }

    public function test_store_creates_project_in_current_tenant(): void
    {
        [$tenant] = $this->makeTenantContext();

        $this->post('/projects', [
            'name' => 'New Project',
            'description' => 'desc',
        ])->assertRedirect();

        $this->assertDatabaseHas('projects', [
            'name' => 'New Project',
            'tenant_id' => $tenant->id,
        ]);
    }

    public function test_update_modifies_own_project(): void
    {
        [$tenant] = $this->makeTenantContext();
        $project = Project::create(['name' => 'Old']);

        $this->patch("/projects/{$project->id}", ['name' => 'Renamed'])->assertRedirect();

        $this->assertDatabaseHas('projects', ['id' => $project->id, 'name' => 'Renamed', 'tenant_id' => $tenant->id]);
    }

    public function test_destroy_deletes_own_project(): void
    {
        [, $user] = $this->makeTenantContext();
        $project = Project::create(['name' => 'Temp']);
        $task = $project->tasks()->create(['title' => 'Child', 'user_id' => $user->id]);

        $this->delete("/projects/{$project->id}")->assertRedirect();

        $this->assertSoftDeleted('projects', ['id' => $project->id]);
        $this->assertSoftDeleted('tasks', ['id' => $task->id]);
    }

    public function test_project_description_renders_below_header_as_secondary_text(): void
    {
        $this->makeTenantContext();
        Project::create(['name' => 'Alpha', 'description' => 'Short desc']);

        $this->get('/projects')
            ->assertOk()
            ->assertSee('<p class="mt-1 text-sm text-gray-500">Short desc</p>', false);
    }

    public function test_projects_page_uses_alpine_confirmation_for_delete(): void
    {
        $this->makeTenantContext();
        Project::create(['name' => 'Alpha']);

        $this->get('/projects')
            ->assertOk()
            ->assertSee('x-on:submit.prevent', false)
            ->assertDontSee('onsubmit="return confirm', false);
    }

    public function test_projects_page_renders_accordion_progress_and_create_modal(): void
    {
        [, $user] = $this->makeTenantContext();
        $first = Project::create(['name' => 'Alpha']);
        $first->tasks()->create(['title' => 'Done', 'is_done' => true, 'user_id' => $user->id]);
        $first->tasks()->create(['title' => 'Open', 'is_done' => false, 'user_id' => $user->id]);
        Project::create(['name' => 'Beta']);

        $this->get('/projects')
            ->assertOk()
            ->assertSee('1/2 tareas')
            ->assertSee('Nuevo proyecto')
            ->assertSee('create-project', false)
            ->assertSee('open: true', false)
            ->assertSee('open: false', false)
            ->assertSee("'Alpha'", false)
            ->assertSee('2 tarea(s)?');
    }

    public function test_cannot_update_or_destroy_another_tenant_project(): void
    {
        $this->makeTenantContext();
        $globex = Tenant::create(['name' => 'Globex', 'slug' => 'globex']);
        $foreign = Project::create(['name' => 'Globex Project', 'tenant_id' => $globex->id]);

        $this->patch("/projects/{$foreign->id}", ['name' => 'Hacked'])->assertNotFound();
        $this->delete("/projects/{$foreign->id}")->assertNotFound();

        $this->assertDatabaseHas('projects', ['id' => $foreign->id, 'name' => 'Globex Project']);
    }
}
