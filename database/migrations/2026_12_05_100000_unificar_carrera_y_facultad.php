<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Un solo catálogo: la carrera. Gana un código propio y se quitan las facultades.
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

        Schema::table('materias', function (Blueprint $table) {
            $table->dropForeign(['facultad_id']);
            $table->dropColumn('facultad_id');
        });

        Schema::dropIfExists('facultades');
    }

    public function down(): void
    {
        Schema::create('facultades', function (Blueprint $table) {
            $table->id();
            $table->string('codigo', 20)->unique();
            $table->string('nombre', 120)->unique();
            $table->timestamps();
        });

        Schema::table('materias', function (Blueprint $table) {
            $table->foreignId('facultad_id')->nullable()->after('carrera_id')->constrained('facultades')->restrictOnDelete();
        });

        Schema::table('carreras', function (Blueprint $table) {
            $table->dropUnique(['codigo']);
            $table->dropColumn('codigo');
        });
    }
};
