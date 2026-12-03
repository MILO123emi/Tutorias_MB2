<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SolicitudEdicionPerfil extends Model
{
    use HasFactory;

    protected $table = 'solicitudes_edicion_perfil';

    protected $fillable = ['user_id', 'campus_id', 'cambios', 'motivo'];

    protected function casts(): array
    {
        return ['cambios' => 'array', 'revisado_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function campus(): BelongsTo
    {
        return $this->belongsTo(Campus::class);
    }

    public function revisor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'revisado_por');
    }
}
