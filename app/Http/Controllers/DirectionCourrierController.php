<?php

namespace App\Http\Controllers;

use App\Models\Courrier;
use App\Models\CourrierCirculation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

/**
 * Espace direction : chaque direction voit les courriers qui lui sont
 * affectés par le DG. Elle accuse réception, suit son traitement, dépose
 * un compte rendu et clôture. Suivi indépendant par direction.
 */
class DirectionCourrierController extends Controller
{
    /**
     * Résout les codes destinataires visibles depuis un portail.
     * - portail de direction (sg, ct, dfc...) : son unique code courrier
     * - portail partagé (cellule, inspecteur) : le code rattaché à
     *   l'utilisateur (users.courrier_code) ; un administrateur connecté
     *   en supervision voit tous les codes du portail.
     *
     * @return array{0: array, 1: string|null} [codes, code utilisateur]
     */
    private function resolveCodes(string $portal): array
    {
        $portalCodes = Courrier::codesForPortal($portal);
        if (count($portalCodes) === 1) {
            return [$portalCodes, $portalCodes[0]];
        }

        // Portail partagé : un compte du portail est STRICTEMENT limité à son
        // code. Sans code valide (non rattaché, code obsolète), il ne voit rien.
        $user = Auth::guard($portal)->user();
        if ($user && $user->role === $portal) {
            $code = $user->courrier_code;

            return in_array($code, $portalCodes, true) ? [[$code], $code] : [[], null];
        }

        // Session admin en supervision : vision d'ensemble du portail
        return [$portalCodes, null];
    }

    /** Vue d'ensemble des courriers affectés à la direction. */
    public function index(string $direction)
    {
        $portal = strtolower($direction);
        [$codes, $userCode] = $this->resolveCodes($portal);

        $query = CourrierCirculation::with('courrier')
            ->whereIn('direction', $codes)
            ->latest();

        $statut = request('statut');
        if ($statut) {
            $query->where('statut', $statut);
        }

        $circulations = $query->paginate(20)->appends(request()->query());

        $compteurs = [
            'a_accuser' => CourrierCirculation::whereIn('direction', $codes)->where('statut', 'transmis')->count(),
            'en_cours' => CourrierCirculation::whereIn('direction', $codes)->whereIn('statut', ['accuse_reception', 'en_cours'])->count(),
            'a_repondre' => CourrierCirculation::whereIn('direction', $codes)
                ->whereNotIn('statut', ['repondu', 'cloture'])->count(),
        ];

        $codeLabel = $userCode ? Courrier::label($userCode) : null;

        return view('direction.courrier.index', compact('circulations', 'direction', 'compteurs', 'statut', 'codes', 'userCode', 'codeLabel'));
    }

    public function show(string $direction, int $circulationId)
    {
        $portal = strtolower($direction);
        [$codes, $userCode] = $this->resolveCodes($portal);
        $circulation = CourrierCirculation::with(['courrier.events.user', 'instructor'])
            ->whereIn('direction', $codes)
            ->findOrFail($circulationId);

        $codeLabel = $userCode ? Courrier::label($userCode) : Courrier::label($circulation->direction);

        return view('direction.courrier.show', compact('circulation', 'direction', 'codes', 'userCode', 'codeLabel'));
    }

    /** Accuser réception du courrier. */
    public function accuserReception(string $direction, int $circulationId)
    {
        $circulation = $this->findCirculation($direction, $circulationId);
        abort_unless($circulation->statut === 'transmis', 422, 'Réception déjà accusée.');

        $circulation->update(['statut' => 'accuse_reception', 'received_at' => now()]);
        $circulation->courrier->logEvent('accuse_reception', "Réception accusée par {$circulation->direction}", $this->userId(), $circulation->id);

        return back()->with('success', 'Réception accusée.');
    }

    /** Marquer le traitement en cours. */
    public function demarrer(string $direction, int $circulationId)
    {
        $circulation = $this->findCirculation($direction, $circulationId);
        abort_unless(in_array($circulation->statut, ['accuse_reception', 'transmis'], true), 422);

        $circulation->update([
            'statut' => 'en_cours',
            'started_at' => now(),
            'received_at' => $circulation->received_at ?? now(),
        ]);
        $circulation->courrier->logEvent('traitement_en_cours', "Traitement en cours — {$circulation->direction}", $this->userId(), $circulation->id);

        return back()->with('success', 'Traitement marqué en cours.');
    }

    /** Déposer une réponse / compte rendu (avec fichier optionnel). */
    public function repondre(Request $request, string $direction, int $circulationId)
    {
        $data = $request->validate([
            'response_text' => 'required|string|max:10000',
            'response_file' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:10240',
        ]);

        $circulation = $this->findCirculation($direction, $circulationId);
        abort_if(in_array($circulation->statut, ['repondu', 'cloture'], true), 422, 'Réponse déjà déposée.');

        $filePath = null;
        $fileName = null;
        if ($request->hasFile('response_file')) {
            $file = $request->file('response_file');
            $fileName = $file->getClientOriginalName();
            $filePath = $file->store('courrier-reponses/' . now()->year, 'local');
        }

        $circulation->update([
            'statut' => 'repondu',
            'response_text' => $data['response_text'],
            'response_file_path' => $filePath,
            'response_file_name' => $fileName,
            'responded_at' => now(),
            'received_at' => $circulation->received_at ?? now(),
        ]);

        $circulation->courrier->refreshStatus();
        $circulation->courrier->logEvent('reponse_direction', "Compte rendu déposé par {$circulation->direction}", $this->userId(), $circulation->id);

        return back()->with('success', 'Compte rendu déposé.');
    }

    /** Signaler une difficulté. */
    public function signalerDifficulte(Request $request, string $direction, int $circulationId)
    {
        $data = $request->validate(['difficulte_text' => 'required|string|max:5000']);

        $circulation = $this->findCirculation($direction, $circulationId);
        $circulation->update(['statut' => 'difficulte', 'difficulte_text' => $data['difficulte_text']]);
        $circulation->courrier->logEvent('difficulte_signalee', "Difficulté signalée par {$circulation->direction} : " . $data['difficulte_text'], $this->userId(), $circulation->id);

        return back()->with('success', 'Difficulté signalée au DG.');
    }

    /** Reprendre le traitement après une difficulté. */
    public function reprendre(string $direction, int $circulationId)
    {
        $circulation = $this->findCirculation($direction, $circulationId);
        abort_unless($circulation->statut === 'difficulte', 422);

        $circulation->update(['statut' => 'en_cours']);
        $circulation->courrier->logEvent('traitement_repris', "Traitement repris — {$circulation->direction}", $this->userId(), $circulation->id);

        return back()->with('success', 'Traitement repris.');
    }

    /** Clôturer le traitement après transmission du compte rendu. */
    public function cloturer(string $direction, int $circulationId)
    {
        $circulation = $this->findCirculation($direction, $circulationId);
        abort_unless($circulation->statut === 'repondu', 422, 'Déposez d\'abord un compte rendu.');

        $circulation->update(['statut' => 'cloture', 'closed_at' => now()]);
        $circulation->courrier->refreshStatus();
        $circulation->courrier->logEvent('cloture_direction', "Traitement clôturé par {$circulation->direction}", $this->userId(), $circulation->id);

        return back()->with('success', 'Traitement clôturé.');
    }

    /** Consulter le scan du courrier original. */
    public function document(string $direction, int $circulationId)
    {
        $circulation = $this->findCirculation($direction, $circulationId);
        $courrier = $circulation->courrier;
        abort_unless($courrier->file_path && Storage::exists($courrier->file_path), 404);

        return Storage::download($courrier->file_path, $courrier->file_name ?? 'courrier.pdf');
    }

    /** Télécharger sa propre pièce de réponse. */
    public function reponseDocument(string $direction, int $circulationId)
    {
        $circulation = $this->findCirculation($direction, $circulationId);
        abort_unless($circulation->response_file_path && Storage::exists($circulation->response_file_path), 404);

        return Storage::download($circulation->response_file_path, $circulation->response_file_name ?? 'reponse.pdf');
    }

    private function findCirculation(string $direction, int $circulationId): CourrierCirculation
    {
        [$codes] = $this->resolveCodes(strtolower($direction));

        return CourrierCirculation::whereIn('direction', $codes)->findOrFail($circulationId);
    }

    private function userId(): ?int
    {
        foreach (['web', 'admin', 'dg', 'dtl', 'cpm', 'dpse', 'drh', 'comptable', 'sg', 'ct', 'dfc', 'dsar', 'cellule', 'inspecteur'] as $guard) {
            if (Auth::guard($guard)->check()) {
                return Auth::guard($guard)->id();
            }
        }

        return Auth::id();
    }
}
