<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('codigos_verificacion', function (Blueprint $table) {
            $table->enum('tipo', ['VERIFICAR_CORREO', 'RECUPERAR_PASS', 'REVALIDAR_CORREO'])->change();
        });

        // Las cuentas que ya existían no se bloquean: su correo cuenta como confirmado hoy.
        DB::table('users')->whereNull('email_verified_at')->update(['email_verified_at' => now()]);
    }

    public function down(): void
    {
        DB::table('codigos_verificacion')->where('tipo', 'REVALIDAR_CORREO')->delete();

        Schema::table('codigos_verificacion', function (Blueprint $table) {
            $table->enum('tipo', ['VERIFICAR_CORREO', 'RECUPERAR_PASS'])->change();
        });
    }
};
