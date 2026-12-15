<?php

namespace App\Http\Requests\Api;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AgendarCitaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $negocioId = $this->user()->negocio_id;

        return [
            'servicio_id' => ['required', 'integer', Rule::exists('servicios', 'id')->where('negocio_id', $negocioId)->where('activo', true)],
            'mecanico_id' => ['nullable', 'integer', Rule::exists('empleados', 'id')->where('negocio_id', $negocioId)->where('activo', true)],
            'inicio' => ['required', 'date_format:Y-m-d H:i', 'after:now'],
            'notas' => ['nullable', 'string', 'max:1000'],
            'trae_cliente' => ['nullable', 'array', 'max:50'],
            'trae_cliente.*' => ['integer', 'distinct'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'servicio_id.exists' => 'Ese servicio no está disponible.',
            'mecanico_id.exists' => 'Ese mecánico no está disponible.',
            'inicio.date_format' => 'La hora debe tener el formato AAAA-MM-DD HH:MM.',
        ];
    }
}
