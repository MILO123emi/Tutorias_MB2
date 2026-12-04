<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('materias', function (Blueprint $table) {
            // Nulos en la base por las clases que ya existen; el API los exige al crear y editar.
            $table->string('codigo', 20)->nullable()->unique()->after('id');
            $table->foreignId('facultad_id')->nullable()->after('carrera_id')->constrained('facultades')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('materias', function (Blueprint $table) {
            $table->dropForeign(['facultad_id']);
            $table->dropColumn('facultad_id');
            $table->dropUnique(['codigo']);
            $table->dropColumn('codigo');
        });
    }
};
