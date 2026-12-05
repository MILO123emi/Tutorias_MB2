<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Un solo catálogo visible: la carrera. Las facultades se conservan para revertir sin pérdida.
 * La columna de texto `carreras.facultad` se deja como está, sin uso.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('carreras', function (Blueprint $table) {
            // Nulo en las carreras que ya existen; el API lo exige al crear y editar.
            $table->string('codigo', 20)->nullable()->unique()->after('id');
        });

        // Se conserva el catálogo anterior y sus relaciones, aunque la aplicación ya no los use.
    }

    public function down(): void
    {
        // Compatibilidad con bases donde ya corrió la versión que eliminaba las facultades.
        if (! Schema::hasTable('facultades')) {
            Schema::create('facultades', function (Blueprint $table) {
                $table->id();
                $table->string('codigo', 20)->unique();
                $table->string('nombre', 120)->unique();
                $table->timestamps();
            });
        }
        if (! Schema::hasColumn('materias', 'facultad_id')) {
            Schema::table('materias', function (Blueprint $table) {
                $table->foreignId('facultad_id')->nullable()->constrained('facultades')->restrictOnDelete();
            });
        }

        Schema::table('carreras', function (Blueprint $table) {
            $table->dropUnique(['codigo']);
            $table->dropColumn('codigo');
        });
    }
};
