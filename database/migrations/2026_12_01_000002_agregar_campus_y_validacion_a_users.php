<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->foreignId('campus_id')->nullable()->constrained('campus')->restrictOnDelete();
            $t->string('numero_cuenta', 13)->nullable()->unique();
            $t->enum('estado_cuenta', ['PENDIENTE', 'APROBADA', 'RECHAZADA'])->default('PENDIENTE');
            $t->boolean('es_validador')->default(false);
            $t->boolean('es_admin_principal')->default(false);
            $t->dateTime('revision_solicitada_at')->nullable();
        });
        Schema::table('users', fn (Blueprint $t) => $t->enum('rol', ['ESTUDIANTE', 'ADMIN', 'OBSERVADOR'])->default('ESTUDIANTE')->change());
        $campus = DB::table('campus')->where('nombre', 'San Isidro')->value('id');
        DB::table('users')->update(['estado_cuenta' => 'APROBADA', 'campus_id' => $campus]);
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->dropForeign(['campus_id']);
            $t->dropUnique(['numero_cuenta']);
            $t->dropColumn(['campus_id', 'numero_cuenta', 'estado_cuenta', 'es_validador', 'es_admin_principal', 'revision_solicitada_at']);
        });
        Schema::table('users', fn (Blueprint $t) => $t->enum('rol', ['ESTUDIANTE', 'ADMIN'])->default('ESTUDIANTE')->change());
    }
};
