<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Module de gestion du courrier (cahier des charges CSAR) :
 * registre arrivée/départ, fiche de circulation du DG, suivi par direction.
 * Trois tables centrales : courriers, circulations (par direction), événements.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('courriers', function (Blueprint $table) {
            $table->id();
            $table->enum('type', ['arrivee', 'depart']);
            $table->unsignedInteger('numero_ordre');
            $table->string('numero_reference')->unique(); // CSAR/CE/2026/0001 ou CSAR/CS/2026/0001
            $table->date('date_reception')->nullable();
            $table->date('date_envoi')->nullable();
            $table->date('date_courrier')->nullable(); // date figurant sur le courrier
            $table->string('origine')->nullable();       // expéditeur (arrivée)
            $table->string('destinataire')->nullable();  // destinataire (départ)
            $table->text('objet');
            $table->string('reference_courrier')->nullable();
            $table->string('type_courrier')->nullable(); // invitation, demande, note…
            $table->enum('priorite', ['normale', 'urgente', 'confidentielle'])->default('normale');
            $table->string('service_emetteur')->nullable(); // pour les départs
            $table->string('file_path')->nullable();
            $table->string('file_name')->nullable();
            $table->json('lecture_circuit')->nullable(); // dgcsar, sg, sp_dgcsar
            $table->enum('statut', [
                'enregistre',        // vient d'être saisi par le bureau courrier
                'en_attente_dg',     // préparé pour présentation au DG
                'en_circulation',    // transmis par le DG aux directions
                'partiellement_traite',
                'traite',            // toutes les directions ont répondu
                'classe',
            ])->default('enregistre');
            $table->date('echeance')->nullable();
            $table->boolean('is_example')->default(false);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes(); // aucune suppression définitive

            $table->index(['type', 'statut']);
            $table->index('echeance');
        });

        Schema::create('courrier_circulations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('courrier_id')->constrained('courriers')->cascadeOnDelete();
            $table->string('direction', 20); // DGCSAR, SG, CT, DFC, DSAR, DTL, DRH, DPSE
            $table->json('instructions')->nullable(); // clés d'instructions cochées par le DG
            $table->text('instructions_particulieres')->nullable();
            $table->foreignId('instructed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->datetime('instructed_at')->nullable();
            $table->enum('statut', [
                'transmis',          // transmis à la direction, pas encore accusé
                'accuse_reception',
                'en_cours',
                'repondu',           // compte rendu déposé
                'difficulte',        // difficulté signalée
                'cloture',           // traitement clôturé par la direction
            ])->default('transmis');
            $table->datetime('received_at')->nullable();
            $table->datetime('started_at')->nullable();
            $table->text('response_text')->nullable();
            $table->string('response_file_path')->nullable();
            $table->string('response_file_name')->nullable();
            $table->datetime('responded_at')->nullable();
            $table->text('difficulte_text')->nullable();
            $table->datetime('closed_at')->nullable();
            $table->timestamps();

            $table->index(['direction', 'statut']);
        });

        Schema::create('courrier_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('courrier_id')->constrained('courriers')->cascadeOnDelete();
            $table->foreignId('circulation_id')->nullable()->constrained('courrier_circulations')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action');
            $table->text('details')->nullable();
            $table->datetime('created_at')->useCurrent();

            $table->index('courrier_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('courrier_events');
        Schema::dropIfExists('courrier_circulations');
        Schema::dropIfExists('courriers');
    }
};
