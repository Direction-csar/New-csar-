<?php

namespace App\Services;

use App\Models\PublicRequest;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

/**
 * Service métier unique pour les transitions du workflow des demandes publiques.
 *
 * Centralise les règles de transition, les autorisations par rôle, les motifs
 * obligatoires, l'audit des actions déléguées et la synchronisation du statut
 * legacy `status`. Ne pas dupliquer ces règles dans les contrôleurs.
 */
class RequestWorkflowService
{
    /**
     * Graphe des transitions autorisées sur workflow_status.
     */
    public const GRAPH = [
        'soumise'              => ['en_revue', 'document_attente', 'rejetee'],
        'en_revue'             => ['document_attente', 'transmise_dg', 'rejetee'],
        'document_attente'     => ['en_revue', 'transmise_dg', 'rejetee'],
        'transmise_dg'         => ['signee', 'validee_dg', 'document_attente', 'rejetee', 'annulee'],
        'signee'               => ['scannee', 'validee_dg', 'document_attente', 'rejetee', 'annulee'],
        'scannee'              => ['validee_dg', 'rejetee', 'annulee'],
        'validee_dg'           => ['approuvee', 'rejetee', 'annulee'],
        'approuvee'            => ['en_cours_traitement', 'cloturee'],
        'en_cours_traitement'  => ['cloturee'],
        'rejetee'              => [],
        'annulee'              => [],
        'cloturee'             => [],
    ];

    /**
     * Correspondance workflow_status -> statut legacy `status`.
     */
    public const LEGACY_MAP = [
        'soumise'          => 'pending',
        'en_revue'         => 'pending',
        'document_attente' => 'pending',
        'signee'           => 'pending',
        'scannee'          => 'pending',
        'transmise_dg'         => 'pending',
        'validee_dg'           => 'approved',
        'approuvee'            => 'approved',
        'en_cours_traitement'  => 'approved',
        'rejetee'              => 'rejected',
        'annulee'              => 'cancelled',
        'cloturee'             => 'completed',
    ];

    /**
     * Rôles autorisés à déclencher chaque transition (par statut cible).
     *
     * La signature (« signee ») et la décision (« validee_dg », « approuvee »)
     * relèvent exclusivement de la Direction Générale. L'administrateur
     * général et l'assistant du DG partagent les mêmes droits de traitement
     * administratif (examen, compléments, rejet en triage, signalement) mais
     * n'ont aucun pouvoir décisionnel après transmission — voir advance().
     */
    public const ROLE_MAP = [
        'en_revue'         => ['admin', 'super_admin', 'assistant_dg', 'dg', 'directeur_general'],
        'transmise_dg'     => ['admin', 'super_admin', 'assistant_dg', 'dg', 'directeur_general'],
        'en_cours_traitement' => ['dtl', 'admin', 'super_admin', 'dg', 'directeur_general'],
        'document_attente' => ['admin', 'super_admin', 'assistant_dg', 'dg', 'directeur_general'],
        'signee'           => ['signataire', 'dg', 'directeur_general'],
        'scannee'          => ['scanneur', 'dg', 'directeur_general'],
        'validee_dg'       => ['dg', 'directeur_general'],
        'approuvee'        => ['dg', 'directeur_general'],
        'rejetee'          => ['dg', 'directeur_general', 'admin', 'super_admin', 'assistant_dg'],
        'annulee'          => ['dg', 'directeur_general'],
        'cloturee'         => ['admin', 'super_admin', 'assistant_dg', 'dg', 'directeur_general', 'dtl'],
    ];

    /**
     * Statuts cibles exigeant systématiquement un commentaire/motif.
     */
    public const COMMENT_REQUIRED = ['rejetee', 'document_attente', 'annulee'];

    /**
     * Étapes à partir desquelles le dossier relève de la décision de la
     * Direction : un admin ne peut plus le rejeter en triage.
     */
    public const DECISION_STAGES = ['transmise_dg', 'signee', 'scannee', 'validee_dg'];

    /**
     * Transitions directes autorisées depuis un statut donné.
     */
    public function transitionsFrom(?string $from): array
    {
        return self::GRAPH[$from ?? 'soumise'] ?? [];
    }

    /**
     * Transitions directes autorisées depuis un statut pour un utilisateur donné.
     */
    public function allowedTransitionsFor(?string $from, ?User $user): array
    {
        $allowed = [];
        foreach ($this->transitionsFrom($from) as $to) {
            if ($this->canPerform($user, $to)) {
                $allowed[] = $to;
            }
        }
        return $allowed;
    }

    /**
     * L'utilisateur a-t-il le rôle requis pour la transition cible ?
     */
    public function canPerform(?User $user, string $to): bool
    {
        if (!$user) {
            return false;
        }
        return in_array($user->role, self::ROLE_MAP[$to] ?? [], true);
    }

    /**
     * Effectue une transition directe (un seul pas dans le graphe).
     *
     * @throws ValidationException si la transition, le rôle, le motif ou les
     *                             pièces justificatives requises manquent.
     */
    public function advance(PublicRequest $demande, string $to, ?string $comment, ?User $actor, ?string $publicComment = null): PublicRequest
    {
        return DB::transaction(function () use ($demande, $to, $comment, $actor, $publicComment) {
            $locked = PublicRequest::whereKey($demande->id)->lockForUpdate()->firstOrFail();
            if ($locked->workflow_status !== $demande->getOriginal('workflow_status')
                || $locked->getRawOriginal('workflow_history') !== $demande->getRawOriginal('workflow_history')) {
                throw ValidationException::withMessages(['workflow_status' => 'Le dossier a changé depuis son chargement. Rechargez-le avant de décider.']);
            }
            $result = $this->applyTransition($locked, $to, $comment, $actor, $publicComment);
            $demande->setRawAttributes($result->getAttributes(), true);
            return $result;
        });
    }

    private function applyTransition(PublicRequest $demande, string $to, ?string $comment, ?User $actor, ?string $publicComment): PublicRequest
    {
        $from = $demande->workflow_status ?? 'soumise';
        $comment = $comment !== null ? trim($comment) : null;

        if ($from === $to) {
            return $demande;
        }

        if (!in_array($to, $this->transitionsFrom($from), true)) {
            throw ValidationException::withMessages([
                'workflow_status' => "Transition non autorisée : « {$from} » → « {$to} ». "
                    . 'Transitions possibles : ' . implode(', ', $this->transitionsFrom($from)),
            ]);
        }

        if (!$this->canPerform($actor, $to)) {
            throw ValidationException::withMessages([
                'workflow_status' => "Votre rôle ne permet pas la transition vers « {$to} ».",
            ]);
        }

        // Un admin peut rejeter en triage (avant signature) mais ne peut pas
        // annuler la décision ou la signature de la Direction.
        if ($to === 'rejetee'
            && in_array($actor?->role, ['admin', 'super_admin', 'assistant_dg'], true)
            && in_array($from, self::DECISION_STAGES, true)) {
            throw ValidationException::withMessages([
                'workflow_status' => 'Seule la Direction Générale peut rejeter une demande signée ou en cours de décision.',
            ]);
        }

        if (in_array($to, self::COMMENT_REQUIRED, true) && empty(trim((string) $publicComment))) {
            throw ValidationException::withMessages([
                'public_comment' => 'Un motif destiné au demandeur est obligatoire pour cette transition.',
            ]);
        }

        // Pièces justificatives obligatoires : pas de "signée" sans document,
        // pas de "scannée" sans scan.
        if ($to === 'signee' && empty($demande->dg_signature_file)) {
            throw ValidationException::withMessages([
                'signature_file' => 'Un document signé doit être enregistré avant de marquer la demande comme signée.',
            ]);
        }
        if ($to === 'scannee' && empty($demande->scan_file)) {
            throw ValidationException::withMessages([
                'scan_file' => 'Un scan du document doit être enregistré avant de marquer la demande comme scannée.',
            ]);
        }

        // Clôture : impossible tant qu'une mission est active ou non achevée
        if ($to === 'cloturee') {
            $demande->loadMissing('missions');
            $active = $demande->missions->whereNotIn('status', ['terminee', 'annulee']);
            if ($active->isNotEmpty()) {
                throw ValidationException::withMessages([
                    'workflow_status' => 'Impossible de clôturer : ' . $active->count()
                        . ' mission(s) encore active(s) (inspection ou sortie de stock non achevée).',
                ]);
            }
        }

        return DB::transaction(function () use ($demande, $from, $to, $comment, $actor, $publicComment) {
            $demande->workflow_status = $to;
            $demande->status = self::LEGACY_MAP[$to] ?? $demande->status;
            // La validation DG doit toujours être tracée, quel que soit le
            // chemin emprunté (dgValidate ou transition directe).
            if ($to === 'validee_dg') {
                $demande->dg_approved_by = $demande->dg_approved_by ?? $actor?->id;
                $demande->dg_approved_at = $demande->dg_approved_at ?? now();
            }
            if (in_array($to, ['validee_dg', 'approuvee', 'rejetee', 'cloturee'], true) && empty($demande->processed_date)) {
                $demande->processed_date = now()->toDateString();
            }
            $demande->save();

            $eventId = (string) \Illuminate\Support\Str::uuid();
            $demande->logWorkflowAction("Transition: {$from} → {$to}", $comment, $actor?->id, [
                'id' => $eventId, 'from_status' => $from, 'to_status' => $to,
                'public_comment' => in_array($to, self::COMMENT_REQUIRED, true) ? trim($publicComment) : null,
            ]);

            // Transmission officielle au DTL dès que la demande est approuvée
            if ($to === 'approuvee' && empty($demande->dtl_transmitted_at)) {
                $demande->update([
                    'dtl_transmitted_at' => now(),
                    'dtl_transmitted_by' => $actor?->id,
                ]);
                $demande->logWorkflowAction('Transmise au DTL', 'Dossier approuvé transmis à la Direction Technique et Logistique', $actor?->id);
            }

            RequestNotificationService::prepare($demande, $eventId, $from, $to);
            $this->notifyPortals($demande, $to);
            return $demande->fresh();
        });
    }

    /**
     * Notifications internes (cloche des portails) selon l'étape atteinte :
     * - transmise_dg : tous les comptes DG sont alertés qu'un dossier attend leur décision
     * - approuvee    : tous les comptes DTL sont alertés qu'un dossier est à traiter
     */
    private function notifyPortals(PublicRequest $demande, string $to): void
    {
        try {
            $targets = match ($to) {
                'transmise_dg' => [
                    'roles' => ['dg', 'directeur_general'],
                    'title' => 'Dossier à examiner',
                    'message' => "Le dossier {$demande->tracking_code} ({$demande->full_name}) a été transmis à la Direction générale et attend votre décision.",
                    'url' => route('dg.demandes.show', $demande->id),
                    'icon' => 'fa-inbox',
                ],
                'approuvee' => [
                    'roles' => ['dtl'],
                    'title' => 'Dossier approuvé à traiter',
                    'message' => "Le dossier {$demande->tracking_code} ({$demande->full_name}) a été approuvé par la Direction générale. Émettez le ticket de retrait.",
                    'url' => route('dtl.demandes.show', $demande->id),
                    'icon' => 'fa-check-circle',
                ],
                default => null,
            };

            if (!$targets) {
                return;
            }

            $users = User::whereIn('role', $targets['roles'])->where('is_active', true)->get();
            foreach ($users as $user) {
                \App\Models\Notification::create([
                    'type' => 'workflow_demande',
                    'title' => $targets['title'],
                    'message' => $targets['message'],
                    'icon' => $targets['icon'],
                    'user_id' => $user->id,
                    'action_url' => $targets['url'],
                    'read' => false,
                    'data' => ['public_request_id' => $demande->id, 'tracking_code' => $demande->tracking_code],
                ]);
            }
        } catch (\Throwable $e) {
            // Les notifications ne doivent jamais bloquer le workflow
            \Illuminate\Support\Facades\Log::warning('workflow portal notification failed: ' . $e->getMessage());
        }
    }

    /**
     * Décision de la Directrice : valide (scannee → validee_dg) ou rejette
     * (motif obligatoire). La validation exige le préalable signature + scan.
     */
    public function dgValidate(PublicRequest $demande, bool $approved, ?string $comment, ?User $actor, ?string $publicComment = null): PublicRequest
    {
        return DB::transaction(fn () => $this->applyDgDecision($demande, $approved, $comment, $actor, $publicComment));
    }

    private function applyDgDecision(PublicRequest $demande, bool $approved, ?string $comment, ?User $actor, ?string $publicComment): PublicRequest
    {
        if ($approved) {
            // Le DG décide directement depuis la transmission : le service
            // traverse automatiquement les étapes intermédiaires (signée,
            // scannée) sans exiger le dépôt manuel de pièces.
            $path = $this->findPath($demande->workflow_status, 'validee_dg');
            if ($path === null) {
                throw ValidationException::withMessages([
                    'workflow_status' => 'Ce dossier ne peut plus être validé (statut actuel : ' . ($demande->workflow_status ?? 'inconnu') . ').',
                ]);
            }
            foreach ($path as $step) {
                $demande = $this->advance($demande, $step, $step === 'validee_dg'
                    ? ($comment ?: 'Validée par la Direction Générale')
                    : null, $actor);
            }
            $demande->update([
                'dg_approved_by' => $actor?->id,
                'dg_approved_at' => now(),
            ]);

            // La décision de la Directrice est la décision officielle : la
            // demande passe immédiatement à « approuvee », ce qui déclenche
            // la transmission effective au DTL (horodatage + notification).
            $demande = $this->advance($demande, 'approuvee', $comment, $actor);

            return $demande;
        }

        if (empty(trim((string) $publicComment))) {
            throw ValidationException::withMessages([
                'dg_comment' => 'Un motif est obligatoire pour rejeter la demande.',
            ]);
        }

        return $this->advance($demande, 'rejetee', $comment, $actor, $publicComment);
    }

    public function markDuplicate(PublicRequest $demande, PublicRequest $original, ?string $comment, ?User $actor): PublicRequest
    {
        if ($demande->id === $original->id) {
            throw ValidationException::withMessages(['original_id' => 'Une demande ne peut pas être son propre doublon.']);
        }
        if (!in_array('rejetee', $this->transitionsFrom($demande->workflow_status), true)) {
            throw ValidationException::withMessages(['workflow_status' => 'Ce dossier ne peut plus être rejeté comme doublon.']);
        }
        return DB::transaction(function () use ($demande, $original, $comment, $actor) {
            $demande = $this->advance($demande, 'rejetee', $comment, $actor, 'Une demande équivalente est déjà en cours de traitement. Contactez le CSAR si nécessaire.');
            $demande->update(['is_duplicate' => true, 'duplicate_of' => $original->id]);
            $demande->logWorkflowAction('Marquée comme doublon', $comment, $actor?->id);
            return $demande;
        });
    }

    /**
     * Chemin de transitions (BFS) d'un statut vers un autre, ou null si
     * impossible. Utilisé uniquement pour les corrections administratives
     * auditées — les transitions de décision restent soumises aux règles
     * de rôle, de motif et de pièces jointes à chaque étape.
     */
    public function findPath(?string $from, string $to): ?array
    {
        $from = $from ?? 'soumise';
        if ($from === $to) {
            return [];
        }

        $queue = [[$from, []]];
        $visited = [$from => true];

        while ($queue) {
            [$current, $path] = array_shift($queue);
            foreach ($this->transitionsFrom($current) as $next) {
                if (isset($visited[$next])) {
                    continue;
                }
                $visited[$next] = true;
                if ($next === $to) {
                    return array_merge($path, [$next]);
                }
                $queue[] = [$next, array_merge($path, [$next])];
            }
        }

        return null;
    }
}
