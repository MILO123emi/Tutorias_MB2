<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('validaciones_cuenta', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->enum('resultado', ['APROBADA', 'RECHAZADA']);
            $t->enum('categoria_motivo', ['FOTO', 'NUMERO_CUENTA', 'CAMPUS', 'DATOS', 'OTRO'])->nullable();
            $t->text('motivo')->nullable();
            $t->foreignId('revisado_por')->constrained('users');
            $t->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('validaciones_cuenta');
    }
};
