<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property string $codigo
 * @property string $nombre
 */
class Facultad extends Model
{
    use HasFactory;

    protected $table = 'facultades';

    protected $fillable = ['codigo', 'nombre'];

    public function materias(): HasMany
    {
        return $this->hasMany(Materia::class);
    }
}
