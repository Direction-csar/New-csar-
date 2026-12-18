<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Ajoute les statuts « transmise_dg » (transmission à la Direction après
 * examen administratif) et « en_cours_traitement » (exécution DTL) au
 * workflow des demandes publiques.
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
                'cloturee',
            ])->default('soumise')->change();
        });
    }

    public function down(): void
    {
        Schema::table('public_requests', function (Blueprint $table) {
            $table->enum('workflow_status', [
                'soumise',
                'en_revue',
                'document_attente',
                'signee',
                'scannee',
                'validee_dg',
                'approuvee',
                'rejetee',
                'cloturee',
            ])->default('soumise')->change();
        });
    }
};
