<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $nombre = env('ADMIN_PRINCIPAL_CAMPUS');
        $campusId = $nombre ? DB::table('campus')->where('nombre', $nombre)->value('id') : null;
        $campusId ??= DB::table('campus')->where('nombre', 'San Isidro')->value('id');

        if ($campusId) {
            DB::table('users')->where('es_admin_principal', true)->whereNull('campus_id')->update(['campus_id' => $campusId]);
        }
    }

    public function down(): void
    {
        DB::table('users')->where('es_admin_principal', true)->update(['campus_id' => null]);
    }
};
