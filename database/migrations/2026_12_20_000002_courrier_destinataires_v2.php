<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Fiche de circulation v2 : renommages organisationnels (DFC→DAF, DPSE→CCPSE)
 * et rattachement d'un utilisateur à un code destinataire (users.courrier_code)
 * pour les cellules et inspections régionales.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('users', 'courrier_code')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('courrier_code', 20)->nullable()->after('role')->index();
            });
        }

        if (Schema::hasTable('courrier_circulations')) {
            DB::table('courrier_circulations')->where('direction', 'DFC')->update(['direction' => 'DAF']);
            DB::table('courrier_circulations')->where('direction', 'DPSE')->update(['direction' => 'CCPSE']);
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('courrier_circulations')) {
            DB::table('courrier_circulations')->where('direction', 'DAF')->update(['direction' => 'DFC']);
            DB::table('courrier_circulations')->where('direction', 'CCPSE')->update(['direction' => 'DPSE']);
        }

        if (Schema::hasColumn('users', 'courrier_code')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('courrier_code');
            });
        }
    }
};
