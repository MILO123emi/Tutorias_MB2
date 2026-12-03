<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sugerencias', function (Blueprint $table) {
            $table->id();
            $table->foreignId('autor_id')->constrained('users')->cascadeOnDelete();
            // Se copia del autor para que cada admin vea solo las de su campus.
            $table->foreignId('campus_id')->nullable()->constrained('campus')->restrictOnDelete();
            $table->enum('tipo', ['SUGERENCIA', 'QUEJA']);
            $table->enum('categoria', ['SOBRE_TUTOR', 'SOBRE_ESTUDIANTE', 'SOBRE_EL_SISTEMA', 'OTRO']);
            $table->string('asunto', 120);
            $table->text('descripcion');
            $table->foreignId('tutoria_id')->nullable()->constrained('tutorias')->nullOnDelete();
            $table->enum('estado', ['ABIERTA', 'EN_REVISION', 'CERRADA'])->default('ABIERTA');
            $table->text('respuesta')->nullable();
            $table->foreignId('atendida_por')->nullable()->constrained('users')->nullOnDelete();
            // dateTime y no timestamp, por MariaDB de XAMPP.
            $table->dateTime('atendida_at')->nullable();
            $table->timestamps();
            $table->index(['estado', 'campus_id']);
            $table->index(['autor_id', 'estado']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sugerencias');
    }
};
