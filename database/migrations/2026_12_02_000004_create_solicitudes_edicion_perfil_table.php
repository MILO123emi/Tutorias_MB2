<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('solicitudes_edicion_perfil', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('campus_id')->nullable()->constrained('campus')->restrictOnDelete();
            $table->json('cambios');
            $table->text('motivo');
            $table->enum('estado', ['PENDIENTE', 'APROBADA', 'RECHAZADA'])->default('PENDIENTE');
            $table->foreignId('revisado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->string('motivo_rechazo', 500)->nullable();
            $table->dateTime('revisado_at')->nullable();
            $table->timestamps();
            $table->index(['estado', 'campus_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('solicitudes_edicion_perfil');
    }
};
