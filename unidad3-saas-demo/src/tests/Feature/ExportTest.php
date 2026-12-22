<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\Tenant;
use App\Models\User;
use App\Tenancy\TenantManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExportTest extends TestCase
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

    public function test_contacts_export_streams_tenant_csv(): void
    {
        [$tenant] = $this->makeTenantContext();
        $tenant->contacts()->create(['name' => 'Ana', 'email' => 'ana@example.com']);
        Tenant::create(['name' => 'Globex', 'slug' => 'globex'])->contacts()->create(['name' => 'Secret Globex']);

        $response = $this->get('/contacts/export');

        $response->assertOk();
        $response->assertHeader('content-type', 'text/csv; charset=utf-8');
        $this->assertStringContainsString(
            'contacts-'.now()->toDateString().'.csv',
            (string) $response->headers->get('content-disposition'),
        );

        $csv = $response->streamedContent();
        $this->assertStringContainsString('name,email,phone,company,notes,created_at', $csv);
        $this->assertStringContainsString('Ana,ana@example.com', $csv);
        $this->assertStringNotContainsString('Secret Globex', $csv);
    }

    public function test_contacts_export_neutralizes_formula_injection(): void
    {
        [$tenant] = $this->makeTenantContext();
        $tenant->contacts()->create(['name' => '=HYPERLINK("http://evil")']);

        $csv = $this->get('/contacts/export')->assertOk()->streamedContent();

        $this->assertStringContainsString("'=HYPERLINK", $csv);
    }

    public function test_projects_export_includes_task_rows_and_empty_projects(): void
    {
        [$tenant, $user] = $this->makeTenantContext();
        $project = Project::create(['name' => 'Alpha', 'description' => 'Desc']);
        $project->tasks()->create([
            'title' => 'First task',
            'user_id' => $user->id,
            'assigned_to' => $user->id,
            'due_date' => '2026-12-31',
            'priority' => 'high',
            'is_done' => true,
        ]);
        Project::create(['name' => 'Beta']);

        $csv = $this->get('/projects/export')->assertOk()->streamedContent();

        $rows = array_map('str_getcsv', array_values(array_filter(explode("\n", trim($csv)))));

        $this->assertSame(['project_name', 'project_description', 'task_title', 'task_priority', 'is_done', 'assigned_to_name', 'due_date', 'created_at'], $rows[0]);
        $this->assertSame('Alpha', $rows[1][0]);
        $this->assertSame('First task', $rows[1][2]);
        $this->assertSame('high', $rows[1][3]);
        $this->assertSame('1', $rows[1][4]);
        $this->assertSame($user->name, $rows[1][5]);
        $this->assertSame('2026-12-31', $rows[1][6]);
        $this->assertSame('Beta', $rows[2][0]);
        $this->assertSame('', $rows[2][2]);
        $this->assertCount(3, $rows);
    }

    public function test_export_buttons_render_on_both_pages(): void
    {
        $this->makeTenantContext();

        $this->get('/contacts')->assertOk()->assertSee('Exportar CSV');
        $this->get('/projects')->assertOk()->assertSee('Exportar CSV');
    }
}
