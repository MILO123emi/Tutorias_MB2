<?php

namespace App\Http\Requests;

use App\Models\Sugerencia;
use App\Models\Tutoria;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class CrearSugerenciaRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        foreach (['asunto', 'descripcion'] as $campo) {
            if (is_string($this->input($campo))) {
                $this->merge([$campo => trim($this->input($campo))]);
            }
        }
    }

    public function authorize(): bool
    {
        return $this->user()?->rol === 'ESTUDIANTE';
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'tipo' => ['required', Rule::in(Sugerencia::TIPOS)],
            'categoria' => ['required', Rule::in(Sugerencia::CATEGORIAS)],
            'asunto' => ['required', 'string', 'min:5', 'max:120'],
            'descripcion' => ['required', 'string', 'min:10', 'max:2000'],
            'tutoria_id' => ['nullable', 'integer'],
            'estado' => ['prohibited'], 'respuesta' => ['prohibited'], 'autor_id' => ['prohibited'], 'campus_id' => ['prohibited'],
        ];
    }

    /** @return array<int, callable> */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty() || ! $this->filled('tutoria_id')) {
                return;
            }

            // Solo puede ligar una tutoría en la que participó.
            $usuario = $this->user()->id;
            $participa = Tutoria::whereKey($this->integer('tutoria_id'))
                ->where(fn ($q) => $q->where('estudiante_id', $usuario)->orWhere('tutor_id', $usuario))
                ->exists();

            if (! $participa) {
                $validator->errors()->add('tutoria_id', 'Elija una de sus tutorías.');
            }
        }];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['tipo' => 'tipo', 'categoria' => 'categoría', 'asunto' => 'asunto', 'descripcion' => 'descripción', 'tutoria_id' => 'tutoría'];
    }
}
