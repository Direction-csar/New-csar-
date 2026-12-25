<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Courrier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

/**
 * Bureau courrier : enregistrement des courriers arrivée/départ, registre,
 * préparation pour le DG, classement. Réservé admin / assistant DG.
 */
class CourrierController extends Controller
{
    public function index(Request $request)
    {
        $onglet = $request->get('onglet', 'tous');
        $query = Courrier::withCount('circulations')->latest();

        match ($onglet) {
            'arrivee' => $query->where('type', 'arrivee'),
            'depart' => $query->where('type', 'depart'),
            'en_attente_dg' => $query->where('statut', 'en_attente_dg'),
            'en_circulation' => $query->whereIn('statut', ['en_circulation', 'partiellement_traite']),
            'traites' => $query->where('statut', 'traite'),
            'classes' => $query->where('statut', 'classe'),
            'urgents' => $query->where('priorite', 'urgente'),
            'en_retard' => $query->whereNotNull('echeance')
                ->whereDate('echeance', '<', now())
                ->whereNotIn('statut', ['traite', 'classe']),
            default => null,
        };

        if ($search = trim((string) $request->get('q', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('numero_reference', 'like', "%{$search}%")
                    ->orWhere('objet', 'like', "%{$search}%")
                    ->orWhere('origine', 'like', "%{$search}%")
                    ->orWhere('destinataire', 'like', "%{$search}%")
                    ->orWhere('reference_courrier', 'like', "%{$search}%");
            });
        }
        if ($direction = $request->get('direction')) {
            $query->whereHas('circulations', fn ($q) => $q->where('direction', $direction));
        }

        $courriers = $query->paginate(20)->appends($request->query());

        $compteurs = [
            'en_attente_dg' => Courrier::where('statut', 'en_attente_dg')->count(),
            'en_circulation' => Courrier::whereIn('statut', ['en_circulation', 'partiellement_traite'])->count(),
            'en_retard' => Courrier::whereNotNull('echeance')->whereDate('echeance', '<', now())
                ->whereNotIn('statut', ['traite', 'classe'])->count(),
            'urgents' => Courrier::where('priorite', 'urgente')->whereNotIn('statut', ['traite', 'classe'])->count(),
        ];

        return view('admin.courrier.index', compact('courriers', 'onglet', 'compteurs'));
    }

    public function create(Request $request)
    {
        $type = $request->get('type', 'arrivee');
        abort_unless(in_array($type, ['arrivee', 'depart'], true), 404);

        return view('admin.courrier.create', ['type' => $type]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'type' => 'required|in:arrivee,depart',
            'date_reception' => 'required_if:type,arrivee|nullable|date',
            'date_envoi' => 'required_if:type,depart|nullable|date',
            'date_courrier' => 'nullable|date',
            'origine' => 'required_if:type,arrivee|nullable|string|max:255',
            'destinataire' => 'required_if:type,depart|nullable|string|max:255',
            'objet' => 'required|string|max:2000',
            'reference_courrier' => 'nullable|string|max:255',
            'type_courrier' => 'nullable|string|max:100',
            'priorite' => 'required|in:normale,urgente,confidentielle',
            'service_emetteur' => 'nullable|string|max:255',
            'echeance' => 'nullable|date',
            'lecture_circuit' => 'nullable|array',
            'lecture_circuit.*' => 'in:dgcsar,sg,sp_dgcsar',
            'document' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:10240',
        ]);

        [$ordre, $reference] = Courrier::nextReference($data['type']);

        $filePath = null;
        $fileName = null;
        if ($request->hasFile('document')) {
            $file = $request->file('document');
            $fileName = $file->getClientOriginalName();
            $filePath = $file->store('courriers/' . now()->year, 'local');
        }

        $courrier = Courrier::create([
            'type' => $data['type'],
            'numero_ordre' => $ordre,
            'numero_reference' => $reference,
            'date_reception' => $data['date_reception'] ?? null,
            'date_envoi' => $data['date_envoi'] ?? null,
            'date_courrier' => $data['date_courrier'] ?? null,
            'origine' => $data['origine'] ?? null,
            'destinataire' => $data['destinataire'] ?? null,
            'objet' => $data['objet'],
            'reference_courrier' => $data['reference_courrier'] ?? null,
            'type_courrier' => $data['type_courrier'] ?? null,
            'priorite' => $data['priorite'],
            'service_emetteur' => $data['service_emetteur'] ?? null,
            'echeance' => $data['echeance'] ?? null,
            'lecture_circuit' => $data['lecture_circuit'] ?? null,
            'file_path' => $filePath,
            'file_name' => $fileName,
            'statut' => 'enregistre',
            'created_by' => Auth::id(),
        ]);

        $courrier->logEvent(
            $data['type'] === 'arrivee' ? 'enregistrement_arrivee' : 'enregistrement_depart',
            "Courrier enregistré sous la référence {$reference}",
            Auth::id()
        );

        return redirect()->route('admin.courrier.show', $courrier->id)
            ->with('success', "Courrier enregistré sous la référence {$reference}.");
    }

    public function show(int $id)
    {
        $courrier = Courrier::with(['circulations.instructor', 'events.user', 'creator'])->findOrFail($id);

        return view('admin.courrier.show', compact('courrier'));
    }

    /** Présenter le courrier au DG (passe en attente de lecture DG). */
    public function presenterDg(int $id)
    {
        $courrier = Courrier::findOrFail($id);
        abort_if(in_array($courrier->statut, ['en_circulation', 'partiellement_traite', 'traite', 'classe'], true), 422,
            'Ce courrier a déjà été transmis ou classé.');

        $courrier->update(['statut' => 'en_attente_dg']);
        $courrier->logEvent('presentation_dg', 'Courrier préparé pour présentation au DG', Auth::id());

        return back()->with('success', 'Courrier présenté au DG.');
    }

    /** Classer définitivement le courrier (archivage). */
    public function classer(int $id)
    {
        $courrier = Courrier::findOrFail($id);
        $courrier->update(['statut' => 'classe']);
        $courrier->logEvent('classement', 'Courrier classé aux archives', Auth::id());

        return back()->with('success', 'Courrier classé.');
    }

    /** Mettre à jour l'échéance de traitement. */
    public function echeance(Request $request, int $id)
    {
        $data = $request->validate(['echeance' => 'nullable|date']);
        $courrier = Courrier::findOrFail($id);
        $courrier->update(['echeance' => $data['echeance'] ?? null]);
        $courrier->logEvent('echeance', 'Échéance fixée au ' . ($data['echeance'] ?? 'aucune'), Auth::id());

        return back()->with('success', 'Échéance mise à jour.');
    }

    /** Téléchargement du scan du courrier. */
    public function document(int $id)
    {
        $courrier = Courrier::findOrFail($id);
        abort_unless($courrier->file_path && Storage::exists($courrier->file_path), 404);

        return Storage::download($courrier->file_path, $courrier->file_name ?? 'courrier.pdf');
    }

    /** Fiche de circulation imprimable en PDF. */
    public function fichePdf(int $id)
    {
        $courrier = Courrier::with(['circulations.instructor', 'creator'])->findOrFail($id);
        $logoPath = public_path('images/csar-logo-vectoriel-01.png');
        $logoBase64 = is_file($logoPath) ? 'data:image/png;base64,' . base64_encode(file_get_contents($logoPath)) : null;

        $pdf = app('dompdf.wrapper');
        $pdf->loadView('admin.courrier.fiche-pdf', compact('courrier', 'logoBase64'));
        $pdf->setPaper('a4', 'portrait');

        return $pdf->download('fiche-circulation-' . str_replace('/', '-', $courrier->numero_reference) . '.pdf');
    }
}
