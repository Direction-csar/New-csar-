<?php

namespace App\Http\Controllers\DG;

use App\Http\Controllers\Controller;
use App\Models\Archive;
use App\Models\ArchiveFolder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

/**
 * Vue transversale des archives pour la Direction Générale.
 * Lecture seule sur TOUTES les directions : recherche globale,
 * filtres (direction, dossier, année, type, période), statistiques.
 * La création/modification/suppression reste du ressort des directions.
 */
class ArchiveController extends Controller
{
    public const DIRECTIONS = ['CPM', 'DFC', 'DPSE', 'DRH', 'DTL', 'INSPECTEUR', 'COMPTABLE'];

    public function index(Request $request)
    {
        Gate::authorize('viewAny', Archive::class);

        $query = Archive::with('folder', 'creator')->whereNull('deleted_at');

        if ($request->filled('direction')) {
            $query->where('direction', strtoupper($request->direction));
        }
        if ($request->filled('folder_id')) {
            $query->where('folder_id', $request->folder_id);
        }
        if ($request->filled('annee')) {
            $query->where('annee', $request->annee);
        }
        if ($request->filled('reference')) {
            $query->where('reference', 'like', '%' . $request->reference . '%');
        }
        if ($request->filled('q')) {
            $query->where(function ($q) use ($request) {
                $q->where('title', 'like', '%' . $request->q . '%')
                  ->orWhere('reference', 'like', '%' . $request->q . '%')
                  ->orWhere('description', 'like', '%' . $request->q . '%');
            });
        }
        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }
        if ($request->filled('mime_type')) {
            $query->where('mime_type', $request->mime_type);
        }

        $archives = $query->orderByDesc('annee')->orderByDesc('created_at')->paginate(20)->withQueryString();

        // Statistiques globales (toutes directions, indépendantes des filtres)
        $stats = [
            'total' => Archive::whereNull('deleted_at')->count(),
            'size' => Archive::whereNull('deleted_at')->sum('file_size'),
            'this_year' => Archive::whereNull('deleted_at')->where('annee', now()->year)->count(),
            'by_direction' => Archive::whereNull('deleted_at')
                ->selectRaw('direction, COUNT(*) as total')
                ->groupBy('direction')
                ->pluck('total', 'direction'),
        ];

        $folders = ArchiveFolder::when($request->filled('direction'), function ($q) use ($request) {
                $q->where('direction', strtoupper($request->direction));
            })
            ->orderBy('direction')->orderBy('name')
            ->get(['id', 'name', 'direction', 'parent_id']);

        $annees = Archive::distinct()->orderByDesc('annee')->pluck('annee');
        $mimeTypes = Archive::distinct()->pluck('mime_type');

        return view('dg.archives.index', [
            'archives' => $archives,
            'folders' => $folders,
            'annees' => $annees,
            'mimeTypes' => $mimeTypes,
            'stats' => $stats,
            'directions' => self::DIRECTIONS,
            'request' => $request,
        ]);
    }

    public function show(Archive $archive)
    {
        Gate::authorize('view', $archive);

        $archive->accessLogs()->create([
            'user_id' => Auth::id(),
            'action' => 'view',
            'ip_address' => request()->ip(),
        ]);

        return view('dg.archives.show', [
            'archive' => $archive->load('folder', 'creator', 'accessLogs.user'),
        ]);
    }

    public function download(Archive $archive)
    {
        Gate::authorize('download', $archive);

        $archive->accessLogs()->create([
            'user_id' => Auth::id(),
            'action' => 'download',
            'ip_address' => request()->ip(),
        ]);

        return Storage::disk('public')->download($archive->file_path, $archive->file_name);
    }
}
