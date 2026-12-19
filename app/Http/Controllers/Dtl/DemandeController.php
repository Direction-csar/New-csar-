<?php

namespace App\Http\Controllers\Dtl;

use App\Http\Controllers\Controller;
use App\Models\AidTicket;
use App\Models\Product;
use App\Models\PublicRequest;
use App\Models\RequestMission;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Portail DTL : dossiers approuvés transmis par la Direction,
 * instructions opérationnelles et affectation des missions
 * (inspecteurs terrain et magasiniers).
 */
class DemandeController extends Controller
{
    /** Dossiers approuvés transmis au DTL */
    public function index()
    {
        $demandes = PublicRequest::whereNotNull('dtl_transmitted_at')
            ->with(['missions.assignee'])
            ->orderBy('dtl_transmitted_at', 'desc')
            ->paginate(15);

        $stats = [
            'transmises' => PublicRequest::whereNotNull('dtl_transmitted_at')->count(),
            'a_instruire' => PublicRequest::whereNotNull('dtl_transmitted_at')
                ->whereDoesntHave('missions')->count(),
            'missions_actives' => RequestMission::whereIn('status', ['affectee', 'en_cours'])->count(),
            'cloturees' => PublicRequest::where('workflow_status', 'cloturee')->count(),
        ];

        return view('dtl.demandes.index', [
            'demandes' => $demandes,
            'stats' => $stats,
            'direction' => 'dtl',
        ]);
    }

    /** Détail d'un dossier transmis + liste des missions */
    public function show($id)
    {
        $demande = PublicRequest::whereNotNull('dtl_transmitted_at')
            ->with(['missions.assignee', 'missions.assignedBy', 'dgApprover', 'aidTicket.items', 'aidTicket.warehouse'])
            ->findOrFail($id);

        $inspecteurs = User::where('role', 'inspecteur')->where('is_active', true)->get();
        $magasiniers = User::where('role', 'magasinier')->where('is_active', true)->get();

        return view('dtl.demandes.show', [
            'demande' => $demande,
            'inspecteurs' => $inspecteurs,
            'magasiniers' => $magasiniers,
            'warehouses' => Warehouse::orderBy('name')->get(['id', 'name']),
            'products' => Product::orderBy('name')->get(['id', 'name']),
            'direction' => 'dtl',
        ]);
    }

    /** Instruction opérationnelle générale du DTL sur le dossier */
    public function instruct(Request $request, $id)
    {
        $request->validate([
            'instructions' => 'required|string|max:3000',
        ]);

        $demande = PublicRequest::whereNotNull('dtl_transmitted_at')->findOrFail($id);
        $demande->update(['dtl_instructions' => $request->instructions]);
        $demande->logWorkflowAction('Instruction DTL', $request->instructions, Auth::id());

        // Le dossier passe en cours de traitement des que le DTL l'instruit
        if ($demande->workflow_status === 'approuvee') {
            try {
                app(\App\Services\RequestWorkflowService::class)
                    ->advance($demande, 'en_cours_traitement', 'Prise en charge par le DTL', Auth::user());
            } catch (\Throwable $e) {
                // non bloquant : l'instruction est deja enregistree
            }
        }

        return redirect()->back()->with('success', 'Instruction enregistrée sur le dossier.');
    }

    /** Affecter une mission (inspection ou sortie de stock) */
    public function storeMission(Request $request, $id)
    {
        $request->validate([
            'type' => 'required|in:inspection,stock_exit',
            'assigned_to' => 'required|exists:users,id',
            'instructions' => 'required|string|max:3000',
        ]);

        $demande = PublicRequest::whereNotNull('dtl_transmitted_at')
            ->whereIn('workflow_status', ['approuvee', 'en_cours_traitement'])
            ->findOrFail($id);

        $assignee = User::findOrFail($request->assigned_to);
        $expectedRole = $request->type === RequestMission::TYPE_INSPECTION ? 'inspecteur' : 'magasinier';
        if ($assignee->role !== $expectedRole) {
            return redirect()->back()->withInput()
                ->with('error', "La mission « {$request->type} » doit être affectée à un utilisateur de rôle « {$expectedRole} ».");
        }

        try {
            DB::transaction(function () use ($demande, $request, $assignee) {
                $demande = PublicRequest::whereKey($demande->id)->lockForUpdate()->firstOrFail();
                abort_unless(in_array($demande->workflow_status, ['approuvee', 'en_cours_traitement'], true), 409, 'Le dossier ne permet plus de nouvelle mission.');
                $mission = RequestMission::create([
                    'public_request_id' => $demande->id,
                    'type' => $request->type,
                    'assigned_by' => Auth::id(),
                    'assigned_to' => $assignee->id,
                    'instructions' => $request->instructions,
                    'status' => 'affectee',
                ]);

                $demande->logWorkflowAction(
                    'Mission affectée',
                    "Mission {$mission->type} #{$mission->id} affectée à {$assignee->name} par le DTL",
                    Auth::id()
                );

                // Notification interne au destinataire
                try {
                    \App\Models\Notification::create([
                        'type' => 'mission_affectee',
                        'title' => 'Nouvelle mission',
                        'message' => "Mission {$mission->type_label} #{$mission->id} sur le dossier {$demande->tracking_code}.",
                        'user_id' => $assignee->id,
                    ]);
                } catch (\Exception $e) {
                    Log::warning('Notification mission échouée: ' . $e->getMessage());
                }
            });
        } catch (\Exception $e) {
            Log::error('Erreur création mission: ' . $e->getMessage());
            return redirect()->back()->withInput()->with('error', 'Erreur lors de la création de la mission.');
        }

        return redirect()->back()->with('success', 'Mission créée et affectée.');
    }

    /** Valider le rapport soumis : la mission est terminée */
    public function validateMission($missionId)
    {
        $mission = RequestMission::with('request')->findOrFail($missionId);
        if ($mission->status !== 'rapport_soumis') {
            return redirect()->back()->with('error', 'Seul un rapport soumis peut être validé.');
        }

        DB::transaction(function () use ($mission) {
            $mission->update([
                'status' => 'terminee',
                'completed_at' => now(),
                'reviewed_by' => Auth::id(),
                'reviewed_at' => now(),
            ]);
            $mission->request?->logWorkflowAction(
                'Rapport validé par le DTL',
                "Mission #{$mission->id} : rapport accepté et mission clôturée.",
                Auth::id()
            );
            $this->notifyAssignee($mission, 'Rapport validé',
                "Votre rapport sur la mission #{$mission->id} a été validé par le DTL.");
        });

        return redirect()->back()->with('success', 'Rapport validé, mission terminée.');
    }

    /** Demander une correction : le rapport repasse en cours avec consigne */
    public function requestCorrection(Request $request, $missionId)
    {
        $request->validate(['review_comment' => 'required|string|max:2000']);

        $mission = RequestMission::with('request')->findOrFail($missionId);
        if ($mission->status !== 'rapport_soumis') {
            return redirect()->back()->with('error', 'Seul un rapport soumis peut faire l\'objet d\'une correction.');
        }

        DB::transaction(function () use ($mission, $request) {
            $mission->update([
                'status' => 'en_cours',
                'review_comment' => $request->review_comment,
                'reviewed_by' => Auth::id(),
                'reviewed_at' => now(),
            ]);
            $mission->request?->logWorkflowAction(
                'Correction demandée par le DTL',
                "Mission #{$mission->id} : {$request->review_comment}",
                Auth::id()
            );
            $this->notifyAssignee($mission, 'Correction demandée',
                "Mission #{$mission->id} : {$request->review_comment}");
        });

        return redirect()->back()->with('success', 'Correction demandée à l\'agent.');
    }

    /**
     * Émettre le ticket de retrait du kit pour le demandeur.
     * Le DTL connaît le lieu de retrait : il choisit l'entrepôt ou saisit
     * un lieu libre, compose le kit (produits/quantités) et les instructions.
     * Le ticket devient immédiatement visible sur la page de suivi public.
     */
    public function storeTicket(Request $request, $id)
    {
        $request->validate([
            'warehouse_id' => 'nullable|exists:warehouses,id',
            'pickup_location' => 'nullable|string|max:255',
            'pickup_date' => 'nullable|date|after_or_equal:today',
            'pickup_instructions' => 'nullable|string|max:2000',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'nullable|exists:products,id',
            'items.*.label' => 'required|string|max:150',
            'items.*.quantity' => 'required|numeric|min:0.01',
            'items.*.unit' => 'required|string|max:30',
        ]);

        $demande = PublicRequest::whereNotNull('dtl_transmitted_at')
            ->whereIn('workflow_status', ['approuvee', 'en_cours_traitement'])
            ->findOrFail($id);

        if (empty($request->warehouse_id) && empty(trim((string) $request->pickup_location))) {
            return redirect()->back()->withInput()
                ->with('error', 'Indiquez un entrepôt ou un lieu de retrait libre.');
        }

        if ($demande->aidTicket && $demande->aidTicket->status !== AidTicket::STATUS_CANCELLED) {
            return redirect()->back()->with('error', 'Un ticket actif existe déjà pour ce dossier.');
        }

        $ticket = DB::transaction(function () use ($demande, $request) {
            $ticket = AidTicket::create([
                'public_request_id' => $demande->id,
                'warehouse_id' => $request->warehouse_id,
                'pickup_location' => $request->pickup_location,
                'pickup_date' => $request->pickup_date,
                'pickup_instructions' => $request->pickup_instructions,
                'issued_by' => Auth::id(),
                'issued_at' => now(),
            ]);

            foreach ($request->items as $item) {
                $ticket->items()->create([
                    'product_id' => $item['product_id'] ?? null,
                    'label' => $item['label'],
                    'quantity' => $item['quantity'],
                    'unit' => $item['unit'],
                ]);
            }

            return $ticket;
        });

        // Notification du demandeur : son ticket est disponible dans le suivi
        try {
            if (filter_var($demande->email, FILTER_VALIDATE_EMAIL)) {
                \Illuminate\Support\Facades\Mail::send('emails.ticket-available', [
                    'demande' => $demande,
                    'ticket' => $ticket,
                ], function ($message) use ($demande) {
                    $message->to($demande->email, $demande->full_name)
                        ->subject('Votre ticket de retrait est disponible - ' . $demande->tracking_code);
                });
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('ticket email failed: ' . $e->getMessage());
        }

        $demande->logWorkflowAction(
            'Ticket de retrait émis',
            "Ticket {$ticket->ticket_code} — retrait à " . $ticket->pickupLabel(),
            Auth::id()
        );

        // Les magasiniers du point de retrait sont informés qu'un demandeur
        // viendra récupérer son kit : ils doivent le préparer puis le marquer « prêt ».
        try {
            $magasiniers = User::where('role', 'magasinier')->where('is_active', true)
                ->when($ticket->warehouse_id, fn ($q) => $q->where('warehouse_id', $ticket->warehouse_id))
                ->get();
            $contenu = $ticket->items->map(fn ($i) => $i->label . ' x' . $i->quantity . ' ' . $i->unit)->implode(', ');
            foreach ($magasiniers as $m) {
                \App\Models\Notification::create([
                    'type' => 'kit_a_preparer',
                    'title' => 'Kit à préparer : ' . $demande->tracking_code,
                    'message' => "{$demande->full_name} viendra retirer son kit à {$ticket->pickupLabel()}" .
                        ($ticket->pickup_date ? ' à partir du ' . $ticket->pickup_date->format('d/m/Y') : '') .
                        ". Contenu : {$contenu}. Préparez le kit puis marquez-le « prêt ».",
                    'icon' => 'fa-box',
                    'user_id' => $m->id,
                    'read' => false,
                    'data' => ['public_request_id' => $demande->id, 'ticket_id' => $ticket->id, 'ticket_code' => $ticket->ticket_code],
                ]);
            }
        } catch (\Throwable $e) {
            Log::warning('Notification magasinier échouée: ' . $e->getMessage());
        }

        // Le dossier passe en cours de traitement si ce n'est pas déjà fait
        if ($demande->workflow_status === 'approuvee') {
            try {
                app(\App\Services\RequestWorkflowService::class)
                    ->advance($demande, 'en_cours_traitement', 'Émission du ticket de retrait', Auth::user());
            } catch (\Throwable $e) {
                // non bloquant : le ticket est déjà émis
            }
        }

        return redirect()->back()->with('success', "Ticket {$ticket->ticket_code} émis : visible sur le suivi du demandeur.");
    }

    /** Annuler un ticket émis par erreur (jamais scanné) */
    public function cancelTicket(Request $request, $id)
    {
        $demande = PublicRequest::whereNotNull('dtl_transmitted_at')->findOrFail($id);
        $ticket = $demande->aidTicket;

        if (!$ticket || $ticket->status === AidTicket::STATUS_CANCELLED) {
            return redirect()->back()->with('error', 'Aucun ticket actif à annuler.');
        }
        if ($ticket->status === AidTicket::STATUS_COLLECTED) {
            return redirect()->back()->with('error', 'Impossible : le kit a déjà été remis (ticket scanné).');
        }

        $ticket->update(['status' => AidTicket::STATUS_CANCELLED]);
        $demande->logWorkflowAction('Ticket de retrait annulé', "Ticket {$ticket->ticket_code} annulé par le DTL", Auth::id());

        return redirect()->back()->with('success', "Ticket {$ticket->ticket_code} annulé. Vous pouvez en émettre un nouveau.");
    }

    /**
     * Clôturer un dossier approuvé une fois les missions achevées.
     * La transition passe par le service métier : rôle « dtl », graphe
     * (approuvee → cloturee) et blocage si une mission reste active.
     */
    public function cloture(Request $request, $id)
    {
        $request->validate(['comment' => 'nullable|string|max:2000']);

        $demande = PublicRequest::whereNotNull('dtl_transmitted_at')->findOrFail($id);

        try {
            app(\App\Services\RequestWorkflowService::class)
                ->advance($demande, 'cloturee', $request->input('comment'), Auth::user());

            return redirect()->back()->with('success', 'Dossier clôturé.');
        } catch (\Illuminate\Validation\ValidationException $e) {
            return redirect()->back()->with('error', collect($e->errors())->flatten()->first() ?? 'Clôture impossible.');
        } catch (\Exception $e) {
            Log::error('Erreur clôture DTL: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Erreur lors de la clôture du dossier.');
        }
    }

    /** Notification interne à l'agent affecté (best effort) */
    private function notifyAssignee(RequestMission $mission, string $title, string $message): void
    {
        try {
            \App\Models\Notification::create([
                'type' => 'mission_revue',
                'title' => $title,
                'message' => $message,
                'user_id' => $mission->assigned_to,
            ]);
        } catch (\Exception $e) {
            Log::warning('Notification revue mission échouée: ' . $e->getMessage());
        }
    }

    /** Annuler une mission (DTL ou admin) */
    public function cancelMission(Request $request, $missionId)
    {
        $request->validate(['reason' => 'required|string|max:1000']);

        $mission = RequestMission::with('request')->findOrFail($missionId);
        if (in_array($mission->status, ['terminee', 'annulee'], true)) {
            return redirect()->back()->with('error', 'Mission déjà clôturée.');
        }

        $mission->update(['status' => 'annulee']);
        $mission->request?->logWorkflowAction(
            'Mission annulée',
            "Mission #{$mission->id} annulée par le DTL : {$request->reason}",
            Auth::id()
        );

        return redirect()->back()->with('success', 'Mission annulée.');
    }
}
