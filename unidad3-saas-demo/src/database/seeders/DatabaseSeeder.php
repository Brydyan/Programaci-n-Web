<?php

namespace Database\Seeders;

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $acme = Tenant::firstOrCreate(['slug' => 'acme'], ['name' => 'Acme Corp']);
        $globex = Tenant::firstOrCreate(['slug' => 'globex'], ['name' => 'Globex']);

        //User::where('email', 'demo@example.com')->update(['tenant_id' => $acme->id]);

        $ana = User::updateOrCreate(
            ['email' => 'ana@acme.test'],
            ['name' => 'Ana (Acme)', 'password' => Hash::make('password'), 'tenant_id' => $acme->id, 'is_owner' => true],
        );

        $gil = User::updateOrCreate(
            ['email' => 'gil@globex.test'],
            ['name' => 'Gil (Globex)', 'password' => Hash::make('password'), 'tenant_id' => $globex->id, 'is_owner' => true],
        );

        $web = $acme->projects()->firstOrCreate(
            ['name' => 'Rediseño sitio web'],
            ['description' => 'Migración del sitio corporativo a Laravel.'],
        );
        $web->tasks()->firstOrCreate(['title' => 'Definir paleta de colores'], [
            'user_id' => $ana->id,
            'assigned_to' => $ana->id,
            'due_date' => now()->addDays(3)->toDateString(),
            'priority' => 'high',
        ]);
        $web->tasks()->firstOrCreate(['title' => 'Maquetar landing'], [
            'is_done' => true,
            'assigned_to' => $ana->id,
            'due_date' => now()->subDay()->toDateString(),
            'priority' => 'low',
        ]);

        $erp = $globex->projects()->firstOrCreate(
            ['name' => 'Módulo inventario ERP'],
            ['description' => 'Nuevo módulo de stock para el ERP interno.'],
        );
        $erp->tasks()->firstOrCreate(['title' => 'Modelo de datos de stock'], [
            'user_id' => $gil->id,
            'assigned_to' => $gil->id,
            'due_date' => now()->addDays(7)->toDateString(),
            'priority' => 'medium',
        ]);
        $erp->tasks()->firstOrCreate(['title' => 'Endpoint de movimientos'], [
            'priority' => 'high',
            'due_date' => now()->addDay()->toDateString(),
        ]);

        $acme->contacts()->firstOrCreate(
            ['email' => 'carlos@cliente-acme.com'],
            [
                'name' => 'Carlos Mendoza',
                'phone' => '+51 987 654 321',
                'company' => 'Inversiones Norte',
                'notes' => 'Contacto principal para el rediseño web.',
            ],
        );
        $acme->contacts()->firstOrCreate(
            ['email' => 'lucia@proveedores.pe'],
            [
                'name' => 'Lucía Torres',
                'phone' => '+51 912 345 678',
                'company' => 'Cloud Hosting SAC',
                'notes' => 'Soporte de infraestructura.',
            ],
        );

        $globex->contacts()->firstOrCreate(
            ['email' => 'roberto@logistica-sur.com'],
            [
                'name' => 'Roberto Paredes',
                'phone' => '+51 955 111 222',
                'company' => 'Logística Sur',
                'notes' => 'Proveedor clave de almacén para el ERP.',
            ],
        );
    }
}
