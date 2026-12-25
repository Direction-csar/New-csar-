<?php

namespace App\Http\Controllers\DG;

use App\Http\Controllers\Controller;
use App\Models\Courrier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * DG : lecture des courriers, fiche de circulation (choix des destinataires,
 * instructions, instructions particulières), tableau de bord des indicateurs.
 */
class CourrierController extends Controller
{
    public function index(Request $request)
    {
        // Indicateurs du tableau de bord DG (cahier des charges §5)
        $stats = [
            'total' => Courrier::count(),
            'en_attente_lecture' => Courrier::where('statut', 'en_attente_dg')->count(),
            'en_circulation' => Courrier::whereIn('statut', ['en_circulation', 'partiellement_traite'])->count(),
            'urgents' => Courrier::where('priorite', 'urgente')->whereNotIn('statut', ['traite', 'classe'])->count(),
            'en_retard' => Courrier::whereNotNull('echeance')->whereDate('echeance', '<', now())
                ->whereNotIn('statut', ['traite', 'classe'])->count(),
            'classes' => Courrier::where('statut', 'classe')->count(),
            'traites' => Courrier::where('statut', 'traite')->count(),
        ];

        $aLire = Courrier::where('statut', 'en_attente_dg')->orderBy('created_at')->get();

        $query = Courrier::withCount('circulations')->latest();
        if ($statut = $request->get('statut')) {
            $query->where('statut', $statut);
        }
        if ($direction = $request->get('direction')) {
            $query->whereHas('circulations', fn ($q) => $q->where('direction', $direction));
        }
        if ($search = trim((string) $request->get('q', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('numero_reference', 'like', "%{$search}%")
                    ->orWhere('objet', 'like', "%{$search}%")
                    ->orWhere('origine', 'like', "%{$search}%")
                    ->orWhere('destinataire', 'like', "%{$search}%");
            });
        }
        $tous = $query->paginate(20)->appends($request->query());

        return view('dg.courrier.index', compact('stats', 'aLire', 'tous'));
    }

    public function show(int $id)
    {
        $courrier = Courrier::with(['circulations.instructor', 'events.user', 'creator'])->findOrFail($id);

        return view('dg.courrier.show', [
            'courrier' => $courrier,
            'directions' => Courrier::DIRECTIONS,
            'instructionsDisponibles' => Courrier::INSTRUCTIONS,
        ]);
    }

    /**
     * Fiche de circulation : le DG choisit les destinataires, les instructions,
     * ajoute ses instructions particulières et transmet. Une circulation par
     * direction — chacune a son suivi indépendant.
     */
    public function transmettre(Request $request, int $id)
    {
        $data = $request->validate([
            'destinataires' => 'required|array|min:1',
            'destinataires.*' => 'in:' . implode(',', Courrier::DIRECTIONS),
            'instructions' => 'nullable|array',
            'instructions.*' => 'in:' . implode(',', array_keys(Courrier::INSTRUCTIONS)),
            'instructions_particulieres' => 'nullable|string|max:5000',
            'urgence' => 'nullable|boolean',
        ]);

        $courrier = Courrier::with('circulations')->findOrFail($id);

        abort_if($courrier->statut === 'classe', 422, 'Ce courrier est classé.');

        $instructions = $data['instructions'] ?? [];
        if ($request->boolean('urgence')) {
            $instructions[] = 'urgence_signalee';
            $instructions = array_values(array_unique($instructions));
        }

        DB::transaction(function () use ($courrier, $data, $instructions) {
            foreach (array_unique($data['destinataires']) as $direction) {
                // Ne pas dupliquer une circulation déjà transmise à cette direction
                $existante = $courrier->circulations->firstWhere('direction', $direction);
                if ($existante) {
                    continue;
                }

                $circulation = $courrier->circulations()->create([
                    'direction' => $direction,
                    'instructions' => $instructions,
                    'instructions_particulieres' => $data['instructions_particulieres'] ?? null,
                    'instructed_by' => Auth::id(),
                    'instructed_at' => now(),
                    'statut' => 'transmis',
                ]);

                $courrier->logEvent(
                    'transmission_direction',
                    "Transmis à {$direction} par le DG",
                    Auth::id(),
                    $circulation->id
                );
            }

            if ($courrier->circulations()->exists()) {
                $courrier->update(['statut' => 'en_circulation']);
            }
        });

        return back()->with('success', 'Courrier transmis aux directions sélectionnées.');
    }

    /** Consulter le scan du courrier. */
    public function document(int $id)
    {
        $courrier = Courrier::findOrFail($id);
        abort_unless($courrier->file_path && Storage::exists($courrier->file_path), 404);

        return Storage::download($courrier->file_path, $courrier->file_name ?? 'courrier.pdf');
    }

    /** Télécharger la réponse déposée par une direction. */
    public function reponseDocument(int $id, int $circulationId)
    {
        $courrier = Courrier::findOrFail($id);
        $circulation = $courrier->circulations()->findOrFail($circulationId);
        abort_unless($circulation->response_file_path && Storage::exists($circulation->response_file_path), 404);

        return Storage::download($circulation->response_file_path, $circulation->response_file_name ?? 'reponse.pdf');
    }
}
