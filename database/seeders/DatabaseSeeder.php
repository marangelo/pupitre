<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /** Datos de ejemplo para el listado de Usuarios. */
    public function run(): void
    {
        User::factory()->create([
            'name' => 'Administrador ACM',
            'email' => 'admin@acm.local',
        ]);

        User::factory(30)->create();
        User::factory(12)->unverified()->create();
    }
}
