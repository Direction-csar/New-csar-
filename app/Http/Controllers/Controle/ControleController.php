<?php

namespace App\Http\Controllers\Controle;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\StockMovement;
use App\Models\StockOperation;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\Magasin\WarehouseStockService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * MODULE GESTION DU CONTRÔLE — centralisation nationale.
 *
 * Distinct du portail Inspecteur : ce module offre une vision nationale
 * de consultation et de reporting sur l'ensemble des inspections et
 * opérations de magasins. AUCUN droit de validation, de modification
 * ou d'exécution opérationnelle — ces actions restent réservées aux
 * acteurs opérationnels (inspecteurs, magasiniers, DTL, DG).
 */
class ControleController extends Controller
{
    public function __construct(private WarehouseStockService $stock) {}

    private function user(): User
    {
        return Auth::user();
    }

    private function viewData(array $extra = []): array
    {
        return $extra + [
            'direction' => 'controle',
            'directionLabel' => 'Gestion du contrôle',
            'portal' => 'controle',
            'portalLabel' => 'Gestion du contrôle',
        ];
    }

    /** Tableau de bord national — indicateurs calculés sur les données réelles. */
    public function dashboard()
    {
        $op = fn () => StockOperation::query();
        $mv = fn () => StockMovement::query();

        $stats = [
            'instructions_envoyees'   => $op()->count(),
            'inspections_realisees'   => $op()->whereNotNull('verified_at')->count(),
            'inspections_en_attente'  => $op()->whereIn('status', [
                StockOperation::STATUS_TRANSMISE,
                StockOperation::STATUS_EXECUTEE,
            ])->count(),
            'operations_executees'    => $op()->where('status', StockOperation::STATUS_EXECUTEE)->count(),
            'operations_en_controle'  => $op()->whereIn('status', [
                StockOperation::STATUS_EXECUTEE,
                StockOperation::STATUS_ANOMALIE,
            ])->count(),
            'operations_validees'     => $op()->where('status', StockOperation::STATUS_VERIFIEE)->count(),
            'operations_rejetees'     => $op()->where('status', StockOperation::STATUS_REJETEE)->count(),
            'anomalies'               => $op()->where('status', StockOperation::STATUS_ANOMALIE)->count()
                + $mv()->where('status', 'anomalie')->count(),
            'entrees'                 => $mv()->where('type', 'entry')->where('status', 'verifie')->count(),
            'sorties'                 => $mv()->where('type', 'exit')->where('status', 'verifie')->count(),
            'transferts'              => StockOperation::where('type', StockOperation::TYPE_TRANSFER)->count()
                + $mv()->whereNotNull('numero_transfert')->count(),
            'inventaires'             => $mv()->where('type', 'adjustment')->count(),
            'mouvements_en_attente'   => $mv()->where('status', 'en_attente')->count(),
        ];

        $dernieresOperations = StockOperation::with([
            'warehouse:id,name,region', 'inspector:id,name', 'magasinier:id,name', 'creator:id,name',
        ])->latest('id')->limit(10)->get();

        $derniersMouvements = StockMovement::with(['warehouse:id,name,region', 'creator:id,name'])
            ->latest('id')->limit(10)->get();

        $anomaliesRecentes = StockOperation::with(['warehouse:id,name,region', 'inspector:id,name'])
            ->where('status', StockOperation::STATUS_ANOMALIE)
            ->latest('id')->limit(6)->get();

        $warehousesCount = Warehouse::where('status', 'active')->count();
        $regionsCount = Warehouse::where('status', 'active')->whereNotNull('region')->distinct()->count('region');
        $inspecteursActifs = User::where('role', 'inspecteur')->where('is_active', true)->count();
        $magasiniersActifs = User::where('role', 'magasinier')->where('is_active', true)->count();

        return view('controle.dashboard', $this->viewData(compact(
            'stats', 'dernieresOperations', 'derniersMouvements', 'anomaliesRecentes',
            'warehousesCount', 'regionsCount', 'inspecteursActifs', 'magasiniersActifs'
        )));
    }

    /**
     * Suivi des instructions — circuit complet DTL → Inspecteur → Magasinier → Contrôle.
     * Lecture seule, tous les filtres nationaux.
     */
    public function operations(Request $request)
    {
        $q = StockOperation::with([
            'warehouse:id,name,region', 'destinationWarehouse:id,name',
            'creator:id,name', 'inspector:id,name', 'magasinier:id,name',
            'executor:id,name', 'verifier:id,name',
        ])->orderByDesc('id');

        if ($s = $request->query('status')) {
            $q->where('status', $s);
        }
        if ($t = $request->query('type')) {
            $q->where('type', $t);
        }
        if ($w = $request->query('warehouse_id')) {
            $q->where(fn ($x) => $x->where('warehouse_id', $w)->orWhere('destination_warehouse_id', $w));
        }
        if ($i = $request->query('inspector_id')) {
            $q->where('assigned_inspector_id', $i);
        }
        if ($m = $request->query('magasinier_id')) {
            $q->where('assigned_magasinier_id', $m);
        }
        if ($r = $request->query('region')) {
            $q->whereHas('warehouse', fn ($x) => $x->where('region', $r));
        }
        if ($from = $request->query('from')) {
            $q->whereDate('created_at', '>=', $from);
        }
        if ($to = $request->query('to')) {
            $q->whereDate('created_at', '<=', $to);
        }

        return view('controle.operations', $this->viewData([
            'operations' => $q->paginate(25)->withQueryString(),
            'warehouses' => Warehouse::where('status', 'active')->orderBy('name')->get(['id', 'name', 'region']),
            'inspecteurs' => User::where('role', 'inspecteur')->orderBy('name')->get(['id', 'name']),
            'magasiniers' => User::where('role', 'magasinier')->orderBy('name')->get(['id', 'name']),
            'regions' => Warehouse::whereNotNull('region')->distinct()->orderBy('region')->pluck('region'),
            'statuses' => StockOperation::STATUTS ?? [],
            'filters' => $request->only(['status', 'type', 'warehouse_id', 'inspector_id', 'magasinier_id', 'region', 'from', 'to']),
        ]));
    }

    /** Détail en lecture seule d'une opération — circuit complet traçable. */
    public function operationShow(int $id)
    {
        $op = StockOperation::with([
            'warehouse', 'destinationWarehouse', 'creator', 'inspector', 'magasinier',
            'executor', 'verifier', 'movements.creator', 'movements.warehouse',
        ])->findOrFail($id);

        $audits = AuditLog::where('model_type', StockOperation::class)
            ->where('model_id', $op->id)
            ->orderBy('created_at')
            ->get();

        return view('controle.operation-show', $this->viewData([
            'op' => $op,
            'audits' => $audits,
        ]));
    }

    /** Suivi des mouvements de stock — entrées, sorties, transferts, inventaires. */
    public function mouvements(Request $request)
    {
        $q = StockMovement::with(['warehouse:id,name,region', 'creator:id,name'])
            ->orderByDesc('id');

        $typeMap = ['entree' => 'entry', 'sortie' => 'exit', 'ajustement' => 'adjustment'];
        if ($t = $request->query('mtype')) {
            if ($t === 'transfert') {
                $q->whereNotNull('numero_transfert');
            } elseif (isset($typeMap[$t])) {
                $q->where('type', $typeMap[$t]);
            }
        }
        if ($s = $request->query('status')) {
            $q->where('status', $s);
        }
        if ($w = $request->query('warehouse_id')) {
            $q->where('warehouse_id', $w);
        }
        if ($m = $request->query('magasinier_id')) {
            $q->where('created_by', $m);
        }
        if ($r = $request->query('region')) {
            $q->whereHas('warehouse', fn ($x) => $x->where('region', $r));
        }
        if ($from = $request->query('from')) {
            $q->whereDate('created_at', '>=', $from);
        }
        if ($to = $request->query('to')) {
            $q->whereDate('created_at', '<=', $to);
        }

        return view('controle.mouvements', $this->viewData([
            'mouvements' => $q->paginate(30)->withQueryString(),
            'warehouses' => Warehouse::where('status', 'active')->orderBy('name')->get(['id', 'name', 'region']),
            'magasiniers' => User::where('role', 'magasinier')->orderBy('name')->get(['id', 'name']),
            'regions' => Warehouse::whereNotNull('region')->distinct()->orderBy('region')->pluck('region'),
            'filters' => $request->only(['mtype', 'status', 'warehouse_id', 'magasinier_id', 'region', 'from', 'to']),
        ]));
    }

    /** Suivi des inspections — par inspecteur, charge et résultats. */
    public function inspections(Request $request)
    {
        $inspecteurs = User::where('role', 'inspecteur')
            ->orderBy('name')
            ->get(['id', 'name', 'is_active'])
            ->map(function (User $insp) {
                $base = StockOperation::where('assigned_inspector_id', $insp->id);
                return [
                    'id' => $insp->id,
                    'name' => $insp->name,
                    'is_active' => $insp->is_active,
                    'missions_total' => (clone $base)->count(),
                    'en_cours' => (clone $base)->whereIn('status', [
                        StockOperation::STATUS_AFFECTEE,
                        StockOperation::STATUS_TRANSMISE,
                        StockOperation::STATUS_EXECUTEE,
                    ])->count(),
                    'verifiees' => (clone $base)->where('status', StockOperation::STATUS_VERIFIEE)->count(),
                    'rejetees' => (clone $base)->where('status', StockOperation::STATUS_REJETEE)->count(),
                    'anomalies' => (clone $base)->where('status', StockOperation::STATUS_ANOMALIE)->count(),
                    'magasins' => $insp->inspectionWarehouses()->count(),
                ];
            });

        return view('controle.inspections', $this->viewData([
            'inspecteurs' => $inspecteurs,
        ]));
    }

    /** Anomalies détectées sur l'ensemble du territoire. */
    public function anomalies(Request $request)
    {
        $operations = StockOperation::with(['warehouse:id,name,region', 'inspector:id,name', 'magasinier:id,name'])
            ->whereNotNull('anomaly_report')
            ->orderByDesc('id')
            ->paginate(20, ['*'], 'ops_page');

        return view('controle.anomalies', $this->viewData([
            'operations' => $operations,
        ]));
    }

    /** Historique traçable — journal d'audit du circuit des stocks. */
    public function historique(Request $request)
    {
        $q = AuditLog::whereIn('model_type', [StockOperation::class, StockMovement::class])
            ->with('user:id,name,role')
            ->orderByDesc('id');

        if ($a = $request->query('action')) {
            $q->where('action', 'like', "%{$a}%");
        }
        if ($u = $request->query('user_id')) {
            $q->where('user_id', $u);
        }
        if ($from = $request->query('from')) {
            $q->whereDate('created_at', '>=', $from);
        }
        if ($to = $request->query('to')) {
            $q->whereDate('created_at', '<=', $to);
        }

        return view('controle.historique', $this->viewData([
            'audits' => $q->paginate(40)->withQueryString(),
            'filters' => $request->only(['action', 'user_id', 'from', 'to']),
        ]));
    }
}
