<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ValidacionCuenta extends Model
{
    public $timestamps = false;

    protected $table = 'validaciones_cuenta';

    protected $fillable = ['user_id', 'resultado', 'categoria_motivo', 'motivo', 'revisado_por'];

    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function revisor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'revisado_por');
    }
}
