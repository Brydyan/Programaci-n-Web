<?php

namespace Tests\Feature;

use App\Livewire\ContactForm;
use App\Models\Contact;
use App\Models\Tenant;
use App\Models\User;
use App\Tenancy\TenantManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ContactTest extends TestCase
{
    use RefreshDatabase;

    public function test_tenant_can_crud_contacts_and_is_isolated_from_other_tenants(): void
    {
        $acme = Tenant::create(['name' => 'Acme', 'slug' => 'acme']);
        $globex = Tenant::create(['name' => 'Globex', 'slug' => 'globex']);

        $ana = User::factory()->create(['tenant_id' => $acme->id, 'is_owner' => true]);
        $gil = User::factory()->create(['tenant_id' => $globex->id]);

        $globexContact = $globex->contacts()->create([
            'name' => 'Contacto Secreto Globex',
            'email' => 'secreto@globex.test',
        ]);

        // Fijar contexto en Acme
        app(TenantManager::class)->setTenant($acme);
        $this->actingAs($ana);

        // Crear contacto vía Livewire
        Livewire::test(ContactForm::class)
            ->set('name', 'Cliente Acme')
            ->set('email', 'cliente@acme.test')
            ->set('phone', '+51 900 100 200')
            ->set('company', 'Acme Partner')
            ->set('notes', 'Interesado en plan anual')
            ->call('save')
            ->assertHasNoErrors()
            ->assertSee('Cliente Acme')
            ->assertDontSee('Contacto Secreto Globex');

        $acmeContact = Contact::where('email', 'cliente@acme.test')->first();
        $this->assertNotNull($acmeContact);
        $this->assertSame($acme->id, $acmeContact->tenant_id);

        // El global scope impide que Acme vea o modifique el contacto de Globex
        $this->assertSame(1, Contact::count());

        // Editar contacto propio
        Livewire::test(ContactForm::class)
            ->call('startEdit', $acmeContact->id)
            ->set('editingName', 'Cliente Acme Editado')
            ->call('updateContact')
            ->assertHasNoErrors()
            ->assertSee('Cliente Acme Editado');

        $this->assertDatabaseHas('contacts', [
            'id' => $acmeContact->id,
            'name' => 'Cliente Acme Editado',
        ]);

        // Intentar eliminar contacto de otro tenant devuelve 404 (Livewire convierte ModelNotFoundException en 404)
        Livewire::test(ContactForm::class)
            ->call('deleteContact', $globexContact->id)
            ->assertStatus(404);

        $this->assertDatabaseHas('contacts', ['id' => $globexContact->id]);
    }

    public function test_livewire_contact_actions_dispatch_toasts(): void
    {
        $acme = Tenant::create(['name' => 'Acme', 'slug' => 'acme']);
        $ana = User::factory()->create(['tenant_id' => $acme->id, 'is_owner' => true]);
        app(TenantManager::class)->setTenant($acme);
        $this->actingAs($ana);

        Livewire::test(ContactForm::class)
            ->set('name', 'Cliente Toast')
            ->call('save')
            ->assertDispatched('toast', message: 'Contact created.', type: 'success');

        $this->assertFalse(session()->has('contact_status'));

        $contact = Contact::where('name', 'Cliente Toast')->firstOrFail();

        Livewire::test(ContactForm::class)
            ->call('startEdit', $contact->id)
            ->set('editingName', 'Cliente Toast Editado')
            ->call('updateContact')
            ->assertDispatched('toast', message: 'Contact updated.', type: 'success');

        Livewire::test(ContactForm::class)
            ->call('deleteContact', $contact->id)
            ->assertDispatched('toast', message: 'Contact deleted.', type: 'success');
    }

    public function test_contacts_list_is_paginated_and_resets_on_search(): void
    {
        $acme = Tenant::create(['name' => 'Acme', 'slug' => 'acme']);
        $ana = User::factory()->create(['tenant_id' => $acme->id, 'is_owner' => true]);
        app(TenantManager::class)->setTenant($acme);
        $this->actingAs($ana);

        foreach (range(1, 16) as $i) {
            $acme->contacts()->create(['name' => sprintf('Contact %02d', $i)]);
        }

        Livewire::test(ContactForm::class)
            ->assertSee('Mostrando 1–15 de 16')
            ->call('gotoPage', 2)
            ->assertSee('Mostrando 16–16 de 16')
            ->set('search', 'Contact 01')
            ->assertSee('Mostrando 1–1 de 1');
    }

    public function test_contact_avatars_use_initials_and_deterministic_colors(): void
    {
        $acme = Tenant::create(['name' => 'Acme', 'slug' => 'acme']);
        $ana = User::factory()->create(['tenant_id' => $acme->id, 'is_owner' => true]);
        app(TenantManager::class)->setTenant($acme);
        $this->actingAs($ana);

        $acme->contacts()->create(['name' => 'Ana Ruiz']);
        $acme->contacts()->create(['name' => 'Hugo Paz']);
        $acme->contacts()->create(['name' => 'Oscar Gil']);

        Livewire::test(ContactForm::class)
            ->assertSee('AR')
            ->assertSee('bg-indigo-100 text-indigo-700')
            ->assertSee('HP')
            ->assertSee('bg-emerald-100 text-emerald-700')
            ->assertSee('OG')
            ->assertSee('bg-amber-100 text-amber-700');
    }

    public function test_search_empty_state_offers_clear_action(): void
    {
        $acme = Tenant::create(['name' => 'Acme', 'slug' => 'acme']);
        $ana = User::factory()->create(['tenant_id' => $acme->id, 'is_owner' => true]);
        app(TenantManager::class)->setTenant($acme);
        $this->actingAs($ana);
        $acme->contacts()->create(['name' => 'Ana Ruiz']);

        Livewire::test(ContactForm::class)
            ->set('search', 'zzz')
            ->assertSee("Sin resultados para 'zzz'", false)
            ->assertSee('Limpiar búsqueda')
            ->set('search', '')
            ->assertSee('Ana Ruiz');
    }

    public function test_contact_email_and_phone_have_copy_buttons(): void
    {
        $acme = Tenant::create(['name' => 'Acme', 'slug' => 'acme']);
        $ana = User::factory()->create(['tenant_id' => $acme->id, 'is_owner' => true]);
        app(TenantManager::class)->setTenant($acme);
        $this->actingAs($ana);
        $acme->contacts()->create([
            'name' => 'Ana Ruiz',
            'email' => 'ana@example.com',
            'phone' => '+51 900 100 200',
        ]);

        Livewire::test(ContactForm::class)
            ->assertSee('navigator.clipboard?.writeText', false)
            ->assertSee('ana@example.com')
            ->assertSee('+51 900 100 200');
    }

    public function test_contacts_page_renders_on_tenant_subdomain(): void
    {
        $acme = Tenant::create(['name' => 'Acme', 'slug' => 'acme']);
        $ana = User::factory()->create(['tenant_id' => $acme->id, 'is_owner' => true]);

        $response = $this->actingAs($ana)->get('http://acme.localhost/contacts');

        $response->assertOk();
        $response->assertSee('Contacts');
        $response->assertSee('Acme');
    }
}
