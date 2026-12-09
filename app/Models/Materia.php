<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property string|null $codigo
 * @property string $nombre
 */
class Materia extends Model
{
    use HasFactory;

    protected $table = 'materias';

    protected $fillable = ['codigo', 'nombre', 'carrera_id'];

    public function scopeParaCarrera(Builder $consulta, ?int $carreraId): Builder
    {
        return $consulta->where(fn (Builder $q) => $q->where('carrera_id', $carreraId)->orWhereNull('carrera_id'));
    }

    public function carrera(): BelongsTo
    {
        return $this->belongsTo(Carrera::class);
    }

    public function tutorias(): HasMany
    {
        return $this->hasMany(Tutoria::class);
    }

    // Tutores que dominan esta materia
    public function tutores(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'tutor_materias', 'materia_id', 'tutor_id');
    }
}
