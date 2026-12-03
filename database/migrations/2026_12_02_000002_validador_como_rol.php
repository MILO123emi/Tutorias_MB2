<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('users')->where('es_validador', true)->update(['es_validador' => false]);
        Schema::table('users', function (Blueprint $table) {
            $table->enum('rol', ['ESTUDIANTE', 'ADMIN', 'VALIDADOR'])->default('ESTUDIANTE')->change();
            $table->dropColumn('es_validador');
        });
    }

    public function down(): void
    {
        DB::table('users')->where('rol', 'VALIDADOR')->update(['rol' => 'ESTUDIANTE']);
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('es_validador')->default(false);
            $table->enum('rol', ['ESTUDIANTE', 'ADMIN'])->default('ESTUDIANTE')->change();
        });
    }
};
