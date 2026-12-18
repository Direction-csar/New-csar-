<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;

class Courrier extends Model
{
    use SoftDeletes;

    public const DIRECTIONS = ['DGCSAR', 'SG', 'CT', 'DFC', 'DSAR', 'DTL', 'DRH', 'DPSE'];

    public const INSTRUCTIONS = [
        'me_rendre' => 'Me rendre',
        'a_suivre' => 'À suivre',
        'men_parler' => "M'en parler",
        'etude_avis' => 'Pour étude et avis',
        'a_traiter' => 'À traiter',
        'a_classer' => 'À classer',
        'suite_a_donner' => 'Suite à donner',
        'me_voir' => 'Me voir',
        'large_diffusion' => 'Large diffusion',
        'urgence_signalee' => 'Urgence signalée',
        'confidentiel' => 'Confidentiel',
        'representation_compte_rendu' => 'Représentation et compte rendu',
        'affichage' => 'Affichage',
        'attendre_reaction_dg' => 'Attendre réaction DG',
        'pour_exploitation' => 'Pour exploitation',
        'pour_information' => 'Pour information',
    ];

    public const LECTURE_CIRCUIT = [
        'dgcsar' => 'Lecture DGCSAR',
        'sg' => 'SG',
        'sp_dgcsar' => 'SP DGCSAR',
    ];

    protected $fillable = [
        'type', 'numero_ordre', 'numero_reference',
        'date_reception', 'date_envoi', 'date_courrier',
        'origine', 'destinataire', 'objet', 'reference_courrier',
        'type_courrier', 'priorite', 'service_emetteur',
        'file_path', 'file_name', 'lecture_circuit',
        'statut', 'echeance', 'is_example', 'created_by',
    ];

    protected $casts = [
        'date_reception' => 'date',
        'date_envoi' => 'date',
        'date_courrier' => 'date',
        'echeance' => 'date',
        'lecture_circuit' => 'array',
        'is_example' => 'boolean',
    ];

    public function circulations(): HasMany
    {
        return $this->hasMany(CourrierCirculation::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(CourrierEvent::class)->orderByDesc('created_at');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Numérotation automatique chronologique : CSAR/CE/2026/0001 (entrant)
     * ou CSAR/CS/2026/0001 (sortant). Verrouillé en transaction pour éviter
     * les doublons sur enregistrements simultanés.
     */
    public static function nextReference(string $type): array
    {
        return DB::transaction(function () use ($type) {
            $year = now()->year;
            $prefix = $type === 'depart' ? 'CS' : 'CE';

            // verrou de ligne applicatif sur la table (max existant)
            $max = static::where('type', $type)
                ->whereYear('created_at', $year)
                ->lockForUpdate()
                ->max('numero_ordre');

            $next = ((int) $max) + 1;
            $reference = sprintf('CSAR/%s/%d/%04d', $prefix, $year, $next);

            return [$next, $reference];
        });
    }

    /** Recalcule le statut global selon l'avancement des circulations. */
    public function refreshStatus(): void
    {
        if ($this->statut === 'classe') {
            return;
        }
        // Requête fraîche : la relation peut être en cache avec des statuts obsolètes
        $circulations = $this->circulations()->get();
        if ($circulations->isEmpty()) {
            return;
        }
        $finished = $circulations->whereIn('statut', ['repondu', 'cloture'])->count();
        $total = $circulations->count();

        if ($finished === $total) {
            $this->update(['statut' => 'traite']);
        } elseif ($finished > 0) {
            $this->update(['statut' => 'partiellement_traite']);
        }
    }

    /** En retard : échéance dépassée et pas entièrement traité/classé. */
    public function isLate(): bool
    {
        return $this->echeance
            && $this->echeance->isPast()
            && !in_array($this->statut, ['traite', 'classe'], true);
    }

    public function logEvent(string $action, ?string $details = null, ?int $userId = null, ?int $circulationId = null): void
    {
        $this->events()->create([
            'circulation_id' => $circulationId,
            'user_id' => $userId,
            'action' => $action,
            'details' => $details,
        ]);
    }

    public function statutLabel(): string
    {
        return [
            'enregistre' => 'Enregistré',
            'en_attente_dg' => 'À présenter au DG',
            'en_circulation' => 'En circulation',
            'partiellement_traite' => 'Partiellement traité',
            'traite' => 'Traité',
            'classe' => 'Classé',
        ][$this->statut] ?? $this->statut;
    }
}
