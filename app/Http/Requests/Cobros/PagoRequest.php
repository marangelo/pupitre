<?php

namespace App\Http\Requests\Cobros;

use App\Enums\MetodoPago;
use App\Enums\Moneda;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Registrar un recibo. Aquí se valida la forma; RegistroPagos valida, con los cargos bloqueados,
 * que lo aplicado a cada cargo no supere su saldo y que lo aplicado sume el monto del recibo.
 */
class PagoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // la ruta ya exige rol administrador o caja
    }

    protected function prepareForValidation(): void
    {
        $limpiar = fn ($v) => is_string($v) ? str_replace([',', ' '], '', $v) : $v;
        $aplicar = $this->input('aplicar', []);

        $this->merge([
            'monto' => $limpiar($this->input('monto')),
            'recibido' => $limpiar($this->input('recibido')),
            'moneda' => $this->input('moneda', 'NIO'),
            'aplicar' => is_array($aplicar) ? array_map($limpiar, $aplicar) : $aplicar,
            'referencia' => $this->filled('referencia') ? trim((string) $this->input('referencia')) : null,
        ]);
    }

    public function rules(): array
    {
        return [
            'encargado_id' => ['nullable', 'integer', 'exists:encargados,id'],
            'fecha_pago' => ['required', 'date', 'before_or_equal:today'],
            'metodo' => ['required', Rule::enum(MetodoPago::class)],
            'referencia' => ['nullable', 'required_unless:metodo,'.MetodoPago::Efectivo->value, 'string', 'max:50'],
            'monto' => ['required', 'numeric', 'gt:0', 'max:99999999.99', 'decimal:0,2'],
            'aplicar' => ['required', 'array'],
            'aplicar.*' => ['nullable', 'numeric', 'min:0', 'decimal:0,2'],
            'observaciones' => ['nullable', 'string', 'max:1000'],
            'moneda' => ['required', Rule::enum(Moneda::class)],
            'recibido' => ['nullable', 'required_if:moneda,USD', 'numeric', 'gt:0', 'max:99999999.99', 'decimal:0,2'],
        ];
    }

    public function messages(): array
    {
        return [
            'encargado_id.exists' => 'El encargado no existe.',
            'fecha_pago.required' => 'Escribe la fecha del pago.',
            'fecha_pago.date' => 'Escribe una fecha válida.',
            'fecha_pago.before_or_equal' => 'La fecha del pago no puede ser futura.',
            'metodo.required' => 'Elige el método de pago.',
            'metodo.enum' => 'Elige un método de la lista.',
            'referencia.required_unless' => 'Escribe el número de transferencia, depósito o tarjeta.',
            'referencia.max' => 'La referencia admite hasta 50 caracteres.',
            'monto.required' => 'Escribe el monto recibido.',
            'monto.numeric' => 'Escribe un monto válido.',
            'monto.gt' => 'El monto debe ser mayor que cero.',
            'monto.max' => 'El monto es demasiado grande.',
            'monto.decimal' => 'Usa como máximo 2 decimales.',
            'aplicar.required' => 'Aplica el pago al menos a un cargo.',
            'aplicar.*.numeric' => 'Escribe un monto válido.',
            'aplicar.*.min' => 'No se aplican montos negativos.',
            'aplicar.*.decimal' => 'Usa como máximo 2 decimales.',
            'observaciones.max' => 'Las observaciones son demasiado largas.',
            'moneda.enum' => 'Elige córdobas o dólares.',
            'recibido.required_if' => 'Escribe cuántos dólares entregó.',
            'recibido.numeric' => 'Escribe un monto válido.',
            'recibido.gt' => 'El monto entregado debe ser mayor que cero.',
            'recibido.decimal' => 'Usa como máximo 2 decimales.',
        ];
    }
}
