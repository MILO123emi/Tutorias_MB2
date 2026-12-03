<?php

namespace App\Models;

use Database\Factories\SugerenciaFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Lo que entra al buzón de sugerencias: sugerencias y quejas de estudiantes y tutores.
 *
 * @property-read Carbon|null $atendida_at
 */
class Sugerencia extends Model
{
    /** @use HasFactory<SugerenciaFactory> */
    use HasFactory;

    protected $table = 'sugerencias';

    public const TIPOS = ['SUGERENCIA', 'QUEJA'];

    public const CATEGORIAS = ['SOBRE_TUTOR', 'SOBRE_ESTUDIANTE', 'SOBRE_EL_SISTEMA', 'OTRO'];

    public const ESTADOS = ['ABIERTA', 'EN_REVISION', 'CERRADA'];

    // estado, respuesta y quién la atendió los pone solo el servicio.
    protected $fillable = [
        'autor_id',
        'campus_id',
        'tipo',
        'categoria',
        'asunto',
        'descripcion',
        'tutoria_id',
    ];

    protected function casts(): array
    {
        return [
            'atendida_at' => 'datetime',
        ];
    }

    public function autor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'autor_id');
    }

    public function campus(): BelongsTo
    {
        return $this->belongsTo(Campus::class);
    }

    public function tutoria(): BelongsTo
    {
        return $this->belongsTo(Tutoria::class);
    }

    public function atendidaPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'atendida_por');
    }
}
