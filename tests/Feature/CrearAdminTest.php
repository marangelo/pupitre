<?php

namespace Tests\Feature;

use App\Enums\Rol;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CrearAdminTest extends TestCase
{
    use DatabaseTransactions;

    public function test_crea_el_administrador(): void
    {
        $this->artisan('acm:crear-admin', ['--nombre' => 'Dirección', '--correo' => 'Direccion@ACM.test'])
            ->expectsQuestion('Contraseña (mínimo 8, con letras y números)', 'Segura123')
            ->expectsQuestion('Repite la contraseña', 'Segura123')
            ->assertSuccessful();

        $u = Usuario::where('correo', 'direccion@acm.test')->firstOrFail();
        $this->assertTrue($u->tieneRol(Rol::Administrador));
        $this->assertFalse($u->debe_cambiar_contrasena);
        $this->assertTrue(Hash::check('Segura123', $u->contrasena_hash));
    }

    public function test_rechaza_claves_que_no_coinciden(): void
    {
        $this->artisan('acm:crear-admin', ['--nombre' => 'X', '--correo' => 'x@acm.test'])
            ->expectsQuestion('Contraseña (mínimo 8, con letras y números)', 'Segura123')
            ->expectsQuestion('Repite la contraseña', 'Otra12345')
            ->assertFailed();

        $this->assertDatabaseMissing('usuarios', ['correo' => 'x@acm.test']);
    }
}
