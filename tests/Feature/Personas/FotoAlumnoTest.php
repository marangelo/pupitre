<?php

namespace Tests\Feature\Personas;

use App\Enums\Rol;
use App\Models\Alumno;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FotoAlumnoTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    private function datos(Alumno $a, array $extra = []): array
    {
        return array_merge([
            'codigo' => $a->codigo, 'documento' => $a->documento, 'nombres' => $a->nombres, 'apellidos' => $a->apellidos,
            'fecha_nacimiento' => $a->fecha_nacimiento->toDateString(), 'sexo' => $a->sexo->value,
        ], $extra);
    }

    public function test_sube_la_foto_a_almacenamiento_privado(): void
    {
        $this->actingAs($this->admin());
        $alumno = Alumno::factory()->create();

        $this->put("/alumnos/{$alumno->id}", $this->datos($alumno, ['foto' => UploadedFile::fake()->image('foto.jpg', 300, 300)]))
            ->assertSessionHasNoErrors();

        $ruta = $alumno->fresh()->foto_ruta;
        $this->assertStringStartsWith('alumnos/', $ruta);
        Storage::disk('local')->assertExists($ruta);
        $this->assertStringNotContainsString('http', $ruta);

        $this->get("/alumnos/{$alumno->id}/foto")->assertOk()->assertHeader('Cache-Control', 'max-age=3600, private');
    }

    public function test_reemplazar_y_quitar_borran_el_archivo_anterior(): void
    {
        $this->actingAs($this->admin());
        $alumno = Alumno::factory()->create();

        $this->put("/alumnos/{$alumno->id}", $this->datos($alumno, ['foto' => UploadedFile::fake()->image('a.png')]));
        $primera = $alumno->fresh()->foto_ruta;
        $this->put("/alumnos/{$alumno->id}", $this->datos($alumno, ['foto' => UploadedFile::fake()->image('b.webp')]));
        $segunda = $alumno->fresh()->foto_ruta;

        Storage::disk('local')->assertMissing($primera);
        Storage::disk('local')->assertExists($segunda);

        $this->put("/alumnos/{$alumno->id}", $this->datos($alumno, ['quitar_foto' => '1']));
        $this->assertNull($alumno->fresh()->foto_ruta);
        Storage::disk('local')->assertMissing($segunda);
    }

    public function test_valida_tipo_y_tamano(): void
    {
        $this->actingAs($this->admin());
        $alumno = Alumno::factory()->create();

        $this->put("/alumnos/{$alumno->id}", $this->datos($alumno, ['foto' => UploadedFile::fake()->create('doc.pdf', 100, 'application/pdf')]))
            ->assertSessionHasErrors('foto');
        $this->put("/alumnos/{$alumno->id}", $this->datos($alumno, ['foto' => UploadedFile::fake()->image('grande.jpg')->size(2049)]))
            ->assertSessionHasErrors(['foto' => 'La foto no puede pasar de 2 MB.']);
        $this->put("/alumnos/{$alumno->id}", $this->datos($alumno, ['foto' => UploadedFile::fake()->image('anim.gif')]))
            ->assertSessionHasErrors('foto');
    }

    public function test_la_foto_no_se_ve_sin_sesion_ni_sin_rol(): void
    {
        $alumno = Alumno::factory()->create(['foto_ruta' => 'alumnos/prueba.jpg']);
        Storage::disk('local')->put('alumnos/prueba.jpg', 'x');

        $this->get("/alumnos/{$alumno->id}/foto")->assertRedirect('/login');

        $this->actingAs(Usuario::factory()->conRol(Rol::Encargado)->create());
        $this->get("/alumnos/{$alumno->id}/foto")->assertForbidden();

        $this->actingAs($this->admin());
        $this->get("/alumnos/{$alumno->id}/foto")->assertOk();
    }

    public function test_sin_foto_da_404(): void
    {
        $this->actingAs($this->admin());
        $alumno = Alumno::factory()->create();

        $this->get("/alumnos/{$alumno->id}/foto")->assertNotFound();
    }
}
