<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;

class Courrier extends Model
{
    use SoftDeletes;

    /**
     * Destinataires de la fiche de circulation (reproduit la fiche papier).
     * code => [libellé, groupe, portail]. Portail = slug de connexion
     * (guard) ; 'cellule' et 'inspecteur' sont des portails partagés où
     * chaque utilisateur est rattaché à son code (users.courrier_code).
     */
    /**
     * Destinataires de la fiche de circulation (reproduit l'organigramme CSAR).
     * code => [libelle, groupe, portail]. Portail = slug de connexion
     * (guard) ; 'cellule' est le portail partage des cellules/organes ;
     * 'inspecteur' = portail inspecteur regional ; null = aucun portail
     * dedie (ex: PCA = Conseil d'Administration).
     *
     * Groupes : directions | cellules (organes de coordination/appui)
     *           | inspections (IR regionales) | autres (gouvernance/autres).
     */
    public const DESTINATAIRES = [
        // === DIRECTIONS ===
        'DGCSAR' => ['Direction Generale', 'directions', null],
        'SG' => ['Secretaire General', 'directions', 'sg'],
        'CT' => ['Controle Technique', 'directions', 'ct'],
        'DAF' => ['Direction Administrative et Financiere', 'directions', 'dfc'],
        'DSAR' => ['Direction Securite Alimentaire et Resilience', 'directions', 'dsar'],
        'DTL' => ['Direction Technique et Logistique', 'directions', 'dtl'],
        'DRH' => ['Direction des Ressources Humaines', 'directions', 'drh'],
        'CCPSE' => ['Cellule Planification et Suivi-Evaluation', 'directions', 'dpse'],
        // === CELLULES / ORGANES DE COORDINATION ET APPUI (sous le SG) ===
        'CPM' => ['Cellule Passation des Marches', 'cellules', 'cellule'],
        'CEPSE' => ['CEPSE', 'cellules', 'cellule'],
        'AC' => ['Agence Comptable', 'cellules', 'cellule'],
        'CCG' => ['Controle de Gestion', 'cellules', 'cellule'],
        'CI' => ['Cellule Informatique', 'cellules', 'cellule'],
        'CT/COM' => ['Communication', 'cellules', 'cellule'],
        'COOP_PARTENARIAT' => ['Cooperation et Partenariats', 'cellules', 'cellule'],
        'COURRIER_ARCHIVES' => ['Courrier - Archives et Documentation', 'cellules', 'cellule'],
        'AUDIT_INTERNE' => ['Cellule Audit Interne', 'cellules', 'cellule'],
        // === INSPECTIONS REGIONALES (14) ===
        'IR/DK' => ['Inspection regionale de Dakar', 'inspections', 'inspecteur'],
        'IR/TH' => ['Inspection regionale de Thies', 'inspections', 'inspecteur'],
        'IR/FK' => ['Inspection regionale de Fatick', 'inspections', 'inspecteur'],
        'IR/KL' => ['Inspection regionale de Kaolack', 'inspections', 'inspecteur'],
        'IR/KF' => ['Inspection regionale de Kaffrine', 'inspections', 'inspecteur'],
        'IR/TB' => ['Inspection regionale de Tambacounda', 'inspections', 'inspecteur'],
        'IR/KD' => ['Inspection regionale de Kedougou', 'inspections', 'inspecteur'],
        'IR/KG' => ['Inspection regionale de Kolda', 'inspections', 'inspecteur'],
        'IR/ZG' => ['Inspection regionale de Ziguinchor', 'inspections', 'inspecteur'],
        'IR/LG' => ['Inspection regionale de Louga', 'inspections', 'inspecteur'],
        'IR/SL' => ['Inspection regionale de Saint-Louis', 'inspections', 'inspecteur'],
        'IR/MT' => ['Inspection regionale de Matam', 'inspections', 'inspecteur'],
        'IR/SD' => ['Inspection regionale de Sedhiou', 'inspections', 'inspecteur'],
        'IR/DL' => ['Inspection regionale de Diourbel', 'inspections', 'inspecteur'],
        // === AUTRES / GOUVERNANCE ===
        'PCA' => ['Presidente du Conseil d\'Administration', 'autres', null],
        'DELEGUE_PERSONNEL' => ['Delegue du personnel', 'autres', 'cellule'],
        'SYNDICAT' => ['Syndicat', 'autres', 'cellule'],
        'BUREAU_COURRIER' => ['Bureau courrier', 'autres', 'cellule'],
    ];

    public const GROUPES = [
        'directions' => 'Directions',
        'cellules' => 'Cellules et organes (sous le SG)',
        'inspections' => 'Inspections regionales (IR)',
        'autres' => 'Autres / Gouvernance',
    ];

    public const DIRECTIONS = [
        'DGCSAR', 'SG', 'CT', 'DAF', 'DSAR', 'DTL', 'DRH', 'CCPSE',
        'CPM', 'CEPSE', 'AC', 'CCG', 'CI', 'CT/COM', 'COOP_PARTENARIAT', 'COURRIER_ARCHIVES', 'AUDIT_INTERNE',
        'IR/DK', 'IR/TH', 'IR/FK', 'IR/KL', 'IR/KF', 'IR/TB', 'IR/KD', 'IR/KG', 'IR/ZG', 'IR/LG', 'IR/SL', 'IR/MT', 'IR/SD', 'IR/DL',
        'DELEGUE_PERSONNEL', 'SYNDICAT', 'BUREAU_COURRIER',
    ];

    public static function label(string $code): string
    {
        $d = self::DESTINATAIRES[$code] ?? null;

        return $d ? ($d[0] === $code ? $code : "{$code} — {$d[0]}") : $code;
    }

    /** Codes de destinataires gérés par un portail (slug de guard). */
    public static function codesForPortal(string $portal): array
    {
        return array_keys(array_filter(self::DESTINATAIRES, fn ($d) => $d[2] === $portal));
    }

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
