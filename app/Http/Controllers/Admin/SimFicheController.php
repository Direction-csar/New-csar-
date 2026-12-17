<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SimCollector;
use App\Models\SimFiche;
use App\Models\SimMarket;
use App\Models\SimMobileCollection;
use App\Models\SimProduct;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SimFicheController extends Controller
{
    private const EXPORT_LIMIT = 5000;

    public function index(Request $request)
    {
        $query = $this->ficheQuery($request);
        $status = $request->string('status')->toString();
        $counts = SimFiche::query()->selectRaw('status, COUNT(*) as n')->groupBy('status')->pluck('n', 'status');

        $fiches = (clone $query)->with(['market', 'collector', 'creator'])->withCount('releves')
            ->latest('collected_on')->latest('id')
            ->paginate($this->perPage($request))->withQueryString();

        $stats = [
            'total' => (int) $counts->sum(),
            'submitted' => (int) ($counts[SimFiche::STATUS_SUBMITTED] ?? 0),
            'validated' => (int) ($counts[SimFiche::STATUS_VALIDATED] ?? 0),
            'draft' => (int) ($counts[SimFiche::STATUS_DRAFT] ?? 0),
        ];

        $byCategory = DB::table('sim_mobile_collections as r')
            ->join('sim_products as p', 'p.id', '=', 'r.product_id')
            ->join('sim_product_categories as c', 'c.id', '=', 'p.sim_product_category_id')
            ->selectRaw('c.name as category, AVG(NULLIF(r.price,0)) as producteur, AVG(r.retail_price) as detail, AVG(r.wholesale_price) as gros')
            ->groupBy('c.name')->orderBy('c.name')->get();

        return view('admin.sim.fiches.index', [
            'fiches' => $fiches,
            'stats' => $stats,
            'counts' => $counts,
            'status' => $status,
            'markets' => SimMarket::where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'byCategory' => $byCategory,
        ]);
    }

    public function releves(Request $request)
    {
        $type = $request->query('type') === 'consommation' ? 'consommation' : 'collecte';

        $base = SimMobileCollection::query()
            ->where('sim_mobile_collections.survey_type', $type)
            ->leftJoin('sim_fiches as f', 'f.id', '=', 'sim_mobile_collections.fiche_id')
            ->leftJoin('sim_products as p', 'p.id', '=', 'sim_mobile_collections.product_id')
            ->leftJoin('sim_markets as m', 'm.id', '=', 'sim_mobile_collections.market_id')
            ->leftJoin('sim_collectors as c', 'c.id', '=', 'sim_mobile_collections.collector_id');

        $stats = [
            'lines' => (clone $base)->count(),
            'products' => (clone $base)->distinct('sim_mobile_collections.product_id')->count('sim_mobile_collections.product_id'),
            'markets' => (clone $base)->distinct('sim_mobile_collections.market_id')->count('sim_mobile_collections.market_id'),
        ];
        $counts = (clone $base)->selectRaw('f.status as s, COUNT(*) as n')->groupBy('f.status')->pluck('n', 's');

        $filtered = clone $base;
        if ($request->filled('search')) {
            $filtered->where('p.name', 'like', '%' . $request->string('search') . '%');
        }
        if ($request->filled('week')) {
            $filtered->where('f.iso_week', $request->integer('week'));
        }
        if ($request->filled('year')) {
            $filtered->where('f.iso_year', $request->integer('year'));
        }
        if ($request->filled('market_id')) {
            $filtered->where('sim_mobile_collections.market_id', $request->integer('market_id'));
        }
        if ($request->filled('status')) {
            $filtered->where('f.status', $request->string('status'));
        }

        $rows = $filtered
            ->select('sim_mobile_collections.*', 'f.status as fiche_status', 'f.iso_week', 'f.iso_year', 'p.name as product_name', 'p.unit as product_unit', 'm.name as market_name', 'c.name as collector_name')
            ->orderByDesc('sim_mobile_collections.collection_date')->orderByDesc('sim_mobile_collections.id')
            ->paginate($this->perPage($request))->withQueryString();

        return view('admin.sim.fiches.releves', [
            'type' => $type,
            'typeLabel' => SimFiche::SURVEY_TYPES[$type],
            'rows' => $rows,
            'stats' => $stats,
            'counts' => $counts,
            'markets' => SimMarket::where('is_active', true)->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function create()
    {
        return view('admin.sim.fiches.form', $this->formData(new SimFiche(['collected_on' => now(), 'survey_type' => 'collecte']), collect()));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);

        $fiche = DB::transaction(function () use ($data, $request) {
            $fiche = SimFiche::create([
                'collector_id' => $data['collector_id'],
                'created_by' => $request->user('admin')?->id ?? auth()->id(),
                'sim_market_id' => $data['sim_market_id'],
                'collected_on' => $data['collected_on'],
                'survey_type' => $data['survey_type'],
                'observations' => $data['observations'] ?? null,
                'status' => $request->input('action') === 'submit' ? SimFiche::STATUS_SUBMITTED : SimFiche::STATUS_DRAFT,
            ]);
            $this->syncReleves($fiche, $data['lignes']);

            return $fiche;
        });

        return redirect()->route('admin.sim.fiches.show', $fiche)->with('success', 'Fiche enregistrée.');
    }

    public function show(SimFiche $fiche)
    {
        $fiche->load(['market.department.region', 'collector', 'creator', 'reviewer', 'releves.product']);

        return view('admin.sim.fiches.show', compact('fiche'));
    }

    public function edit(SimFiche $fiche)
    {
        if ($fiche->isLocked()) {
            return redirect()->route('admin.sim.fiches.show', $fiche)->with('error', 'Une fiche validée est verrouillée : rouvrez-la pour la modifier.');
        }

        return view('admin.sim.fiches.form', $this->formData($fiche, $fiche->releves()->get()));
    }

    public function update(Request $request, SimFiche $fiche)
    {
        if ($fiche->isLocked()) {
            return redirect()->route('admin.sim.fiches.show', $fiche)->with('error', 'Une fiche validée est verrouillée.');
        }

        $data = $this->validated($request);

        DB::transaction(function () use ($fiche, $data, $request) {
            $fiche->update([
                'collector_id' => $data['collector_id'],
                'sim_market_id' => $data['sim_market_id'],
                'collected_on' => $data['collected_on'],
                'survey_type' => $data['survey_type'],
                'observations' => $data['observations'] ?? null,
                'status' => $request->input('action') === 'submit' ? SimFiche::STATUS_SUBMITTED : $fiche->status,
            ]);
            $this->syncReleves($fiche, $data['lignes']);
        });

        return redirect()->route('admin.sim.fiches.show', $fiche)->with('success', 'Fiche mise à jour.');
    }

    public function destroy(SimFiche $fiche)
    {
        if ($fiche->isLocked()) {
            return back()->with('error', 'Une fiche validée ne peut pas être supprimée : rouvrez-la d\'abord.');
        }

        DB::transaction(function () use ($fiche) {
            $fiche->releves()->delete();
            $fiche->delete();
        });

        return redirect()->route('admin.sim.fiches.index')->with('success', 'Fiche supprimée.');
    }

    public function status(Request $request, SimFiche $fiche)
    {
        $action = $request->validate([
            'action' => 'required|in:submit,validate,reject,reopen',
            'rejection_reason' => 'required_if:action,reject|nullable|string|max:2000',
        ]);

        $transitions = [
            'submit' => [[SimFiche::STATUS_DRAFT, SimFiche::STATUS_REJECTED], SimFiche::STATUS_SUBMITTED],
            'validate' => [[SimFiche::STATUS_SUBMITTED], SimFiche::STATUS_VALIDATED],
            'reject' => [[SimFiche::STATUS_SUBMITTED], SimFiche::STATUS_REJECTED],
            'reopen' => [[SimFiche::STATUS_VALIDATED, SimFiche::STATUS_REJECTED, SimFiche::STATUS_SUBMITTED], SimFiche::STATUS_DRAFT],
        ];
        [$from, $to] = $transitions[$action['action']];

        if (!in_array($fiche->status, $from, true)) {
            return back()->with('error', 'Cette action n\'est pas possible pour une fiche « ' . $fiche->status_label . ' ».');
        }

        if ($to === SimFiche::STATUS_VALIDATED && !$fiche->releves()->exists()) {
            return back()->with('error', 'Impossible de valider une fiche sans relevé.');
        }

        $reviewed = in_array($to, [SimFiche::STATUS_VALIDATED, SimFiche::STATUS_REJECTED], true);
        $fiche->update([
            'status' => $to,
            'rejection_reason' => $to === SimFiche::STATUS_REJECTED ? $action['rejection_reason'] : null,
            'reviewed_by' => $reviewed ? (auth()->id()) : null,
            'reviewed_at' => $reviewed ? now() : null,
        ]);

        return back()->with('success', 'Statut mis à jour : ' . $fiche->fresh()->status_label . '.');
    }

    public function exports(Request $request)
    {
        return view('admin.sim.fiches.exports', [
            'markets' => SimMarket::where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'total' => SimMobileCollection::count(),
        ]);
    }

    public function export(Request $request, string $format)
    {
        abort_unless(in_array($format, ['xlsx', 'pdf'], true), 404);

        $rows = $this->exportRows($request);
        $filename = 'sim-fiches-' . now()->format('Ymd-His');

        if ($format === 'pdf') {
            return Pdf::loadView('admin.sim.fiches.pdf', ['rows' => $rows, 'generatedAt' => now()])
                ->setPaper('a4', 'landscape')
                ->download($filename . '.pdf');
        }

        $sheet = new Spreadsheet();
        $ws = $sheet->getActiveSheet();
        $ws->setTitle('Relevés SIM');
        $headers = ['Date', 'Semaine', 'Type', 'Marché', 'Enquêteur', 'Produit', 'Unité', 'Quantité', 'Prix producteur', 'Prix détail', 'Prix demi-gros', 'Prix gros', 'Statut'];
        $ws->fromArray($headers, null, 'A1');
        $ws->getStyle('A1:M1')->getFont()->setBold(true);

        $line = 2;
        foreach ($rows as $r) {
            $ws->fromArray([
                optional($r->collection_date)->format('d/m/Y'), $r->week_label, SimFiche::SURVEY_TYPES[$r->survey_type] ?? $r->survey_type,
                $r->market_name, $r->collector_name, $r->product_name, $r->product_unit,
                $r->quantity_collected, $r->price, $r->retail_price, $r->semi_wholesale_price, $r->wholesale_price,
                SimFiche::STATUSES[$r->fiche_status]['label'] ?? '',
            ], null, 'A' . $line++);
        }
        foreach (range('A', 'M') as $col) {
            $ws->getColumnDimension($col)->setAutoSize(true);
        }

        return new StreamedResponse(function () use ($sheet) {
            (new Xlsx($sheet))->save('php://output');
        }, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="' . $filename . '.xlsx"',
        ]);
    }

    private function exportRows(Request $request)
    {
        $query = SimMobileCollection::query()
            ->leftJoin('sim_fiches as f', 'f.id', '=', 'sim_mobile_collections.fiche_id')
            ->leftJoin('sim_products as p', 'p.id', '=', 'sim_mobile_collections.product_id')
            ->leftJoin('sim_markets as m', 'm.id', '=', 'sim_mobile_collections.market_id')
            ->leftJoin('sim_collectors as c', 'c.id', '=', 'sim_mobile_collections.collector_id')
            ->select('sim_mobile_collections.*', 'f.status as fiche_status', 'f.iso_week', 'f.iso_year', 'p.name as product_name', 'p.unit as product_unit', 'm.name as market_name', 'c.name as collector_name');

        foreach (['survey_type' => 'sim_mobile_collections.survey_type', 'market_id' => 'sim_mobile_collections.market_id', 'status' => 'f.status', 'year' => 'f.iso_year', 'week' => 'f.iso_week'] as $input => $column) {
            if ($request->filled($input)) {
                $query->where($column, $request->input($input));
            }
        }

        return $query->orderByDesc('sim_mobile_collections.collection_date')->limit(self::EXPORT_LIMIT)->get()->each(function ($r) {
            $r->week_label = $r->iso_week ? 'S' . str_pad((string) $r->iso_week, 2, '0', STR_PAD_LEFT) . '/' . $r->iso_year : '';
        });
    }

    private function ficheQuery(Request $request)
    {
        $query = SimFiche::query();

        if ($request->filled('search')) {
            $term = '%' . $request->string('search') . '%';
            $query->where(function ($q) use ($term) {
                $q->whereHas('market', fn ($m) => $m->where('name', 'like', $term))
                    ->orWhereHas('collector', fn ($c) => $c->where('name', 'like', $term));
            });
        }
        foreach (['week' => 'iso_week', 'year' => 'iso_year', 'market_id' => 'sim_market_id', 'status' => 'status'] as $input => $column) {
            if ($request->filled($input)) {
                $query->where($column, $request->input($input));
            }
        }

        return $query;
    }

    private function perPage(Request $request): int
    {
        return in_array($request->integer('per_page'), [15, 30, 50, 100], true) ? $request->integer('per_page') : 15;
    }

    private function formData(SimFiche $fiche, $releves): array
    {
        return [
            'fiche' => $fiche,
            'releves' => $releves,
            'markets' => SimMarket::where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'collectors' => SimCollector::where('status', 'active')->orderBy('name')->get(['id', 'name']),
            'products' => SimProduct::where('is_active', true)->orderBy('display_order')->orderBy('name')->get(['id', 'name', 'unit']),
        ];
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'collector_id' => 'required|exists:sim_collectors,id',
            'sim_market_id' => 'required|exists:sim_markets,id',
            'collected_on' => 'required|date|before_or_equal:today',
            'survey_type' => 'required|in:collecte,consommation',
            'observations' => 'nullable|string|max:2000',
            'lignes' => 'required|array|min:1',
            'lignes.*.product_id' => 'required|exists:sim_products,id',
            'lignes.*.quantity' => 'nullable|numeric|min:0',
            'lignes.*.producteur' => 'nullable|numeric|min:0',
            'lignes.*.detail' => 'nullable|numeric|min:0',
            'lignes.*.demi_gros' => 'nullable|numeric|min:0',
            'lignes.*.gros' => 'nullable|numeric|min:0',
            'lignes.*.provenance' => 'nullable|string|max:100',
        ], [
            'lignes.required' => 'Ajoutez au moins un relevé de prix.',
            'lignes.min' => 'Ajoutez au moins un relevé de prix.',
        ]);

        $productIds = collect($data['lignes'])->pluck('product_id');
        if ($productIds->count() !== $productIds->unique()->count()) {
            throw \Illuminate\Validation\ValidationException::withMessages(['lignes' => 'Un produit ne peut apparaître qu\'une seule fois dans la fiche.']);
        }

        return $data;
    }

    private function syncReleves(SimFiche $fiche, array $lignes): void
    {
        $fiche->releves()->delete();

        foreach ($lignes as $ligne) {
            SimMobileCollection::create([
                'fiche_id' => $fiche->id,
                'collector_id' => $fiche->collector_id,
                'market_id' => $fiche->sim_market_id,
                'product_id' => $ligne['product_id'],
                'survey_type' => $fiche->survey_type,
                'provenance' => $ligne['provenance'] ?? null,
                'quantity_collected' => $ligne['quantity'] ?? null,
                'price' => $ligne['producteur'] ?? 0,
                'retail_price' => $ligne['detail'] ?? null,
                'semi_wholesale_price' => $ligne['demi_gros'] ?? null,
                'wholesale_price' => $ligne['gros'] ?? null,
                'collection_date' => $fiche->collected_on,
                'sync_status' => 'synced',
                'synced_at' => now(),
            ]);
        }
    }
}
