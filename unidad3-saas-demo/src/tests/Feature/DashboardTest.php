<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\Tenant;
use App\Models\User;
use App\Tenancy\TenantManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    private function makeTenantContext(): array
    {
        $tenant = Tenant::create(['name' => 'Acme', 'slug' => 'acme']);
        $user = User::factory()->create(['tenant_id' => $tenant->id]);
        app(TenantManager::class)->setTenant($tenant);
        $this->actingAs($user);

        return [$tenant, $user];
    }

    public function test_dashboard_does_not_show_breeze_placeholder(): void
    {
        $this->makeTenantContext();

        $this->get('/dashboard')
            ->assertOk()
            ->assertDontSee("You're logged in!");
    }

    public function test_stat_cards_link_to_their_sections(): void
    {
        $this->makeTenantContext();

        $this->get('/dashboard')
            ->assertOk()
            ->assertSee('href="'.route('projects.index').'"', false)
            ->assertSee('href="'.route('contacts.index').'"', false)
            ->assertSee('hover:shadow-md');
    }

    public function test_empty_state_is_shown_when_everything_is_zero(): void
    {
        $this->makeTenantContext();

        $this->get('/dashboard')
            ->assertOk()
            ->assertSee(__('Create your first project'))
            ->assertSee(__('Add a contact'));
    }

    public function test_layout_renders_toast_container(): void
    {
        $this->makeTenantContext();

        $this->get('/dashboard')
            ->assertOk()
            ->assertSee('x-on:toast.window', false)
            ->assertSee('aria-live="polite"', false);
    }

    public function test_navigation_shows_tenant_badge(): void
    {
        $this->makeTenantContext();

        $this->get('/dashboard')
            ->assertOk()
            ->assertSee('bg-indigo-600 text-white', false)
            ->assertSee('Acme');
    }

    public function test_dashboard_shows_global_progress_and_recent_projects(): void
    {
        [, $user] = $this->makeTenantContext();
        $project = Project::create(['name' => 'Alpha']);
        $project->tasks()->create(['title' => 'Done', 'is_done' => true, 'user_id' => $user->id]);
        $project->tasks()->create(['title' => 'Open', 'is_done' => false, 'user_id' => $user->id]);

        $this->get('/dashboard')
            ->assertOk()
            ->assertSee('50% de tareas completadas')
            ->assertSee('width: 50%', false)
            ->assertSee('Recent projects')
            ->assertSee('1/2 tareas');
    }

    public function test_dashboard_hides_progress_and_recent_projects_when_empty(): void
    {
        $this->makeTenantContext();

        $this->get('/dashboard')
            ->assertOk()
            ->assertDontSee('de tareas completadas')
            ->assertDontSee('Recent projects');
    }

    public function test_stat_cards_have_semantic_borders(): void
    {
        $this->makeTenantContext();

        $this->get('/dashboard')
            ->assertOk()
            ->assertSee('border-l-4 border-indigo-500')
            ->assertSee('border-l-4 border-amber-400')
            ->assertSee('border-l-4 border-emerald-500')
            ->assertSee('border-l-4 border-sky-500');
    }

    public function test_dashboard_shows_my_pending_tasks(): void
    {
        [, $user] = $this->makeTenantContext();
        $project = Project::create(['name' => 'Alpha']);
        $project->tasks()->create([
            'title' => 'Mi pendiente',
            'user_id' => $user->id,
            'assigned_to' => $user->id,
            'due_date' => now()->subDay()->toDateString(),
            'priority' => 'high',
        ]);

        $this->get('/dashboard')
            ->assertOk()
            ->assertSee('Mis tareas pendientes')
            ->assertSee('Mi pendiente')
            ->assertSee('Alta')
            ->assertSee('text-red-600');
    }

    public function test_quick_links_remain_for_users_with_data(): void
    {
        $this->makeTenantContext();
        Project::create(['name' => 'Existing']);

        $this->get('/dashboard')
            ->assertOk()
            ->assertSee(__('Go to projects'))
            ->assertDontSee(__('Create your first project'));
    }
}
