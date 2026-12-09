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

        $ana = User::factory()->create(['tenant_id' => $acme->id]);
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

    public function test_contacts_page_renders_on_tenant_subdomain(): void
    {
        $acme = Tenant::create(['name' => 'Acme', 'slug' => 'acme']);
        $ana = User::factory()->create(['tenant_id' => $acme->id]);

        $response = $this->actingAs($ana)->get('http://acme.localhost/contacts');

        $response->assertOk();
        $response->assertSee('Contacts');
        $response->assertSee('Acme');
    }
}
