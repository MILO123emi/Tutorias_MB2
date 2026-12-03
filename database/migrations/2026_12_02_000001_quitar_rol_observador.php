<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('users')->where('rol', 'OBSERVADOR')->update(['rol' => 'ADMIN']);
        Schema::table('users', fn (Blueprint $table) => $table->enum('rol', ['ESTUDIANTE', 'ADMIN'])->default('ESTUDIANTE')->change());
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->enum('rol', ['ESTUDIANTE', 'ADMIN', 'OBSERVADOR'])->default('ESTUDIANTE')->change());
    }
};
