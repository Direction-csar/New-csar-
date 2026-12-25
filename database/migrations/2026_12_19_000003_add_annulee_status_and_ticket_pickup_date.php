<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 1. Ajoute le statut « annulee » au workflow : annulation de la procédure
 *    par le DG, distincte du rejet (motif administratif particulier).
 * 2. Ajoute la date de retrait prévue sur les tickets de distribution.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('public_requests', function (Blueprint $table) {
            $table->enum('workflow_status', [
                'soumise',
                'en_revue',
                'document_attente',
                'transmise_dg',
                'signee',
                'scannee',
                'validee_dg',
                'approuvee',
                'en_cours_traitement',
                'rejetee',
                'annulee',
                'cloturee',
            ])->default('soumise')->change();
        });

        Schema::table('aid_tickets', function (Blueprint $table) {
            $table->date('pickup_date')->nullable()->after('pickup_location');
        });
    }

    public function down(): void
    {
        Schema::table('public_requests', function (Blueprint $table) {
            $table->enum('workflow_status', [
                'soumise',
                'en_revue',
                'document_attente',
                'transmise_dg',
                'signee',
                'scannee',
                'validee_dg',
                'approuvee',
                'en_cours_traitement',
                'rejetee',
                'cloturee',
            ])->default('soumise')->change();
        });

        Schema::table('aid_tickets', function (Blueprint $table) {
            $table->dropColumn('pickup_date');
        });
    }
};
