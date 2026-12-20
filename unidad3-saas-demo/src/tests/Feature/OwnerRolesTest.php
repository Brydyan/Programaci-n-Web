<?php

namespace Tests\Feature;

use App\Livewire\ContactForm;
use App\Models\Project;
use App\Models\Tenant;
use App\Models\User;
use App\Tenancy\TenantManager;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class OwnerRolesTest extends TestCase
{
    use RefreshDatabase;

    private function makeTenantContext(bool $isOwner): array
    {
        $tenant = Tenant::create(['name' => 'Acme', 'slug' => 'acme']);
        $user = User::factory()->create(['tenant_id' => $tenant->id, 'is_owner' => $isOwner]);
        app(TenantManager::class)->setTenant($tenant);
        $this->actingAs($user);

        return [$tenant, $user];
    }

    public function test_is_owner_helper_returns_boolean(): void
    {
        $owner = User::factory()->create(['is_owner' => true]);
        $member = User::factory()->create(['is_owner' => false]);

        $this->assertTrue($owner->isOwner());
        $this->assertFalse($member->isOwner());
    }

    public function test_non_owner_cannot_destroy_project(): void
    {
        $this->makeTenantContext(isOwner: false);
        $project = Project::create(['name' => 'Alpha']);

        $this->delete("/projects/{$project->id}")->assertForbidden();

        $this->assertDatabaseHas('projects', ['id' => $project->id, 'deleted_at' => null]);
    }

    public function test_owner_can_destroy_project(): void
    {
        $this->makeTenantContext(isOwner: true);
        $project = Project::create(['name' => 'Alpha']);

        $this->delete("/projects/{$project->id}")->assertRedirect();

        $this->assertSoftDeleted('projects', ['id' => $project->id]);
    }

    public function test_non_owner_cannot_delete_contact_via_livewire(): void
    {
        [$tenant] = $this->makeTenantContext(isOwner: false);
        $contact = $tenant->contacts()->create(['name' => 'Ana']);

        // Livewire routes exceptions through Laravel's handler; disable it so
        // the AuthorizationException from the guard propagates.
        $this->withoutExceptionHandling();

        try {
            Livewire::test(ContactForm::class)->call('deleteContact', $contact->id);
            $this->fail('Expected AuthorizationException for a non-owner.');
        } catch (AuthorizationException) {
            $this->assertDatabaseHas('contacts', ['id' => $contact->id, 'deleted_at' => null]);
        }
    }

    public function test_non_owner_does_not_see_delete_buttons(): void
    {
        [$tenant] = $this->makeTenantContext(isOwner: false);
        Project::create(['name' => 'Alpha']);
        $tenant->contacts()->create(['name' => 'Ana']);

        $this->get('/projects')->assertOk()->assertDontSee('Delete');
        Livewire::test(ContactForm::class)->assertDontSee('Delete');
    }

    public function test_owner_sees_delete_buttons(): void
    {
        [$tenant] = $this->makeTenantContext(isOwner: true);
        Project::create(['name' => 'Alpha']);
        $tenant->contacts()->create(['name' => 'Ana']);

        $this->get('/projects')->assertOk()->assertSee('Delete');
        Livewire::test(ContactForm::class)->assertSee('Delete');
    }
}
