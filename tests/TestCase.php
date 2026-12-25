<?php

namespace Tests;

use App\Models\Usuario;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function admin(array $datos = []): Usuario
    {
        return Usuario::factory()->administrador()->create($datos);
    }
}
