<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('materias', function (Blueprint $table): void {
            $table->unsignedBigInteger('carrera_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        if (DB::table('materias')->whereNull('carrera_id')->exists()) {
            throw new RuntimeException('No se puede revertir: existen clases generales sin carrera. Asigne una carrera antes de continuar.');
        }
        Schema::table('materias', function (Blueprint $table): void {
            $table->unsignedBigInteger('carrera_id')->nullable(false)->change();
        });
    }
};
