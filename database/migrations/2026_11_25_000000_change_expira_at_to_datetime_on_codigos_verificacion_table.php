<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('codigos_verificacion', function (Blueprint $table) {
            // Evita la actualización automática del primer TIMESTAMP en MariaDB.
            $table->dateTime('expira_at')->change();
        });
    }

    public function down(): void
    {
        Schema::table('codigos_verificacion', function (Blueprint $table) {
            $table->timestamp('expira_at')->nullable()->change();
        });
    }
};
