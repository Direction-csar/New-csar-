<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Le magasinier prépare physiquement le kit puis le marque « prêt » :
 * le DTL sait que le demandeur peut venir, et le scan final confirme la remise.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('aid_tickets', function (Blueprint $table) {
            $table->timestamp('ready_at')->nullable()->after('status');
            $table->unsignedBigInteger('ready_by')->nullable()->after('ready_at');
        });
    }

    public function down(): void
    {
        Schema::table('aid_tickets', function (Blueprint $table) {
            $table->dropColumn(['ready_at', 'ready_by']);
        });
    }
};
