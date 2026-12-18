<?php

namespace App\Http\Controllers\Api\Mobile;

use App\Http\Controllers\Controller;
use App\Models\SimCollector;
use App\Models\SimFiche;
use App\Models\SimMarket;
use App\Models\SimMobileCollection;
use App\Models\SimProduct;
use App\Models\SimProductCategory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class SimMobileAppController extends Controller
{
    public function catalog(Request $request): JsonResponse
    {
        $surveyType = in_array($request->query('survey_type'), ['collecte', 'consommation'], true)
            ? $request->query('survey_type')
            : 'collecte';

        $categories = SimProductCategory::where('is_active', true)
            ->orderBy('display_order')
            ->orderBy('name')
            ->get()
            ->map(function (SimProductCategory $category) use ($surveyType) {
                $products = SimProduct::where('sim_product_category_id', $category->id)
                    ->where('is_active', true)
                    ->where(function ($q) use ($surveyType) {
                        $q->whereNull('survey_type')->orWhere('survey_type', $surveyType);
                    })
                    ->orderBy('display_order')
                    ->orderBy('name')
                    ->get(['id', 'code', 'name', 'unit'])
                    ->map(fn (SimProduct $p) => [
                        'id' => $p->id,
                        'code' => $p->code,
                        'name' => $p->name,
                        'unit' => $p->unit,
                    ])
                    ->values();

                return [
                    'id' => $category->id,
                    'name' => $category->name,
                    'kind' => str_contains(strtolower($category->name), 'tail') ? 'betail' : 'prix',
                    'products' => $products,
                ];
            })
            ->filter(fn ($c) => count($c['products']) > 0)
            ->values();

        return response()->json(['success' => true, 'data' => $categories]);
    }

    public function marketsStatus(Request $request): JsonResponse
    {
        $collector = $request->user();
        if (!$collector instanceof SimCollector || empty($collector->assigned_zones)) {
            return response()->json(['success' => false, 'message' => "Vous n'avez aucun marché de collecte assigné."], 403);
        }

        $now = now();
        $markets = SimMarket::where('is_active', true)
            ->whereIn('id', $collector->assigned_zones)
            ->with('department.region')
            ->orderBy('name')
            ->get()
            ->map(function (SimMarket $market) use ($collector, $now) {
                $fiche = SimFiche::where('collector_id', $collector->id)
                    ->where('sim_market_id', $market->id)
                    ->where('iso_year', $now->isoWeekYear)
                    ->where('iso_week', $now->isoWeek)
                    ->where('survey_type', 'collecte')
                    ->first();

                return [
                    'id' => $market->id,
                    'name' => $market->name,
                    'commune' => $market->commune,
                    'region' => $market->department?->region?->name,
                    'market_day' => $market->market_day,
                    'market_type' => $market->market_type,
                    'latitude' => $market->latitude,
                    'longitude' => $market->longitude,
                    'week_status' => $fiche?->status,
                    'week_fiche_id' => $fiche?->id,
                ];
            })
            ->values();

        return response()->json(['success' => true, 'data' => $markets]);
    }

    public function submitFiche(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'client_uuid' => 'required|string|max:64',
            'market_id' => 'required|exists:sim_markets,id',
            'collection_date' => 'required|date|before_or_equal:today',
            'survey_type' => 'nullable|in:collecte,consommation',
            'notes' => 'nullable|string|max:2000',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
            'items' => 'required|array|min:1|max:60',
            'items.*.product_id' => 'required|exists:sim_products,id',
            'items.*.quantity' => 'nullable|numeric|min:0',
            'items.*.producer_price' => 'nullable|numeric|min:0',
            'items.*.retail_price' => 'nullable|numeric|min:0',
            'items.*.semi_wholesale_price' => 'nullable|numeric|min:0',
            'items.*.wholesale_price' => 'nullable|numeric|min:0',
            'items.*.high_price' => 'nullable|numeric|min:0',
            'items.*.low_price' => 'nullable|numeric|min:0',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => 'Validation failed', 'errors' => $validator->errors()], 422);
        }

        $collector = $request->user();
        if (!$collector instanceof SimCollector) {
            return response()->json(['success' => false, 'message' => 'Non autorisé'], 401);
        }

        if (empty($collector->assigned_zones) || !in_array((int) $request->market_id, array_map('intval', $collector->assigned_zones), true)) {
            return response()->json(['success' => false, 'message' => 'Ce marché ne vous est pas assigné.'], 403);
        }

        $existing = SimFiche::where('client_uuid', $request->client_uuid)->first();
        if ($existing) {
            return response()->json([
                'success' => true,
                'message' => 'Fiche déjà reçue',
                'data' => ['fiche_id' => $existing->id, 'status' => $existing->status],
            ]);
        }

        $date = Carbon::parse($request->collection_date);
        $surveyType = $request->input('survey_type', 'collecte');

        try {
            $fiche = DB::transaction(function () use ($request, $collector, $date, $surveyType) {
                $fiche = SimFiche::firstOrCreate(
                    [
                        'collector_id' => $collector->id,
                        'sim_market_id' => $request->market_id,
                        'iso_year' => $date->isoWeekYear,
                        'iso_week' => $date->isoWeek,
                        'survey_type' => $surveyType,
                    ],
                    [
                        'collected_on' => $date->toDateString(),
                        'status' => SimFiche::STATUS_SUBMITTED,
                        'client_uuid' => $request->client_uuid,
                    ]
                );

                if (!$fiche->client_uuid) {
                    $fiche->client_uuid = $request->client_uuid;
                }
                if ($request->filled('notes')) {
                    $fiche->observations = trim(($fiche->observations ? $fiche->observations."\n" : '').$request->notes);
                }
                if (in_array($fiche->status, [SimFiche::STATUS_VALIDATED, SimFiche::STATUS_REJECTED, SimFiche::STATUS_DRAFT], true)) {
                    $fiche->status = SimFiche::STATUS_SUBMITTED;
                    $fiche->rejection_reason = null;
                }
                $fiche->save();

                $seen = [];
                foreach ($request->items as $item) {
                    if (isset($seen[$item['product_id']])) {
                        continue;
                    }
                    $seen[$item['product_id']] = true;

                    $high = $item['high_price'] ?? null;
                    $low = $item['low_price'] ?? null;
                    $retail = $item['retail_price'] ?? null;
                    if ($retail === null && $high !== null && $low !== null) {
                        $retail = round(($high + $low) / 2, 2);
                    }

                    SimMobileCollection::updateOrCreate(
                        [
                            'fiche_id' => $fiche->id,
                            'product_id' => $item['product_id'],
                        ],
                        [
                        'collector_id' => $collector->id,
                        'market_id' => $request->market_id,
                        'product_id' => $item['product_id'],
                        'quantity_collected' => $item['quantity'] ?? null,
                        'producer_price' => $item['producer_price'] ?? null,
                        'price' => $retail ?? 0,
                        'retail_price' => $retail,
                        'semi_wholesale_price' => $item['semi_wholesale_price'] ?? null,
                        'wholesale_price' => $item['wholesale_price'] ?? null,
                        'high_price' => $high,
                        'low_price' => $low,
                        'collection_date' => $date->toDateString(),
                        'latitude' => $request->latitude,
                        'longitude' => $request->longitude,
                        'survey_type' => $surveyType,
                        'sync_status' => 'synced',
                        'synced_at' => now(),
                        ]
                    );
                }

                $collector->incrementCollectionCount();

                return $fiche;
            });
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Échec de la soumission',
                'error' => config('app.debug') ? $e->getMessage() : 'Server error',
            ], 500);
        }

        $market = SimMarket::find($request->market_id);
        \App\Services\NotificationService::notifyAdmins(
            'Nouvelle fiche SIM mobile',
            "Le collecteur {$collector->name} a soumis une fiche pour le marché ".($market?->name ?? '').'.',
            'info',
            ['fiche_id' => $fiche->id, 'collector_id' => $collector->id],
            route('admin.sim.fiches.show', $fiche)
        );

        return response()->json([
            'success' => true,
            'message' => 'Fiche envoyée',
            'data' => [
                'fiche_id' => $fiche->id,
                'status' => $fiche->status,
                'lines' => $fiche->releves()->count(),
            ],
        ], 201);
    }

    public function fiches(Request $request): JsonResponse
    {
        $collector = $request->user();

        $fiches = SimFiche::where('collector_id', $collector->id)
            ->withCount('releves')
            ->with('market:id,name')
            ->orderByDesc('collected_on')
            ->limit(60)
            ->get()
            ->map(fn (SimFiche $f) => [
                'id' => $f->id,
                'market' => $f->market?->name,
                'collected_on' => $f->collected_on?->toDateString(),
                'week' => $f->week_label,
                'survey_type' => $f->survey_type,
                'status' => $f->status,
                'status_label' => $f->status_label,
                'rejection_reason' => $f->rejection_reason,
                'lines' => $f->releves_count,
                'submitted_at' => $f->created_at?->toIso8601String(),
            ])
            ->values();

        return response()->json(['success' => true, 'data' => $fiches]);
    }

    public function dashboardStats(Request $request): JsonResponse
    {
        $collector = $request->user();
        $now = now();

        $ownRows = SimMobileCollection::where('collector_id', $collector->id);
        $total = (clone $ownRows)->count();
        $synced = (clone $ownRows)->where('sync_status', 'synced')->count();

        $flagshipNames = ['Riz', 'Mil', 'Arachide'];
        $trends = [];
        foreach ($flagshipNames as $name) {
            $productIds = SimProduct::where('name', 'like', "%{$name}%")->pluck('id');
            $weeks = [];
            for ($i = 7; $i >= 0; $i--) {
                $start = $now->copy()->subWeeks($i)->startOfWeek();
                $avg = SimMobileCollection::whereIn('product_id', $productIds)
                    ->whereNotNull('retail_price')
                    ->where('retail_price', '>', 0)
                    ->whereBetween('collection_date', [$start->toDateString(), $start->copy()->endOfWeek()->toDateString()])
                    ->avg('retail_price');
                $weeks[] = [
                    'week' => 'S'.$start->isoWeek,
                    'average' => $avg ? round((float) $avg, 2) : null,
                ];
            }
            $trends[] = ['product' => $name, 'weeks' => $weeks];
        }

        $since = $now->copy()->subDays(30)->toDateString();
        $repartition = SimMobileCollection::select('product_id', DB::raw('count(*) as c'))
            ->whereNotNull('product_id')
            ->where('collection_date', '>=', $since)
            ->groupBy('product_id')
            ->orderByDesc('c')
            ->limit(6)
            ->get()
            ->map(fn ($row) => [
                'product' => SimProduct::find($row->product_id)?->name ?? 'Autre',
                'count' => (int) $row->c,
            ]);
        $totalRepartition = max(1, $repartition->sum('count'));
        $repartition = $repartition->map(fn ($r) => $r + ['share' => round($r['count'] / $totalRepartition * 100)])->values();

        return response()->json([
            'success' => true,
            'data' => [
                'markets' => count($collector->assigned_zones ?? []),
                'fiches' => SimFiche::where('collector_id', $collector->id)->count(),
                'pending' => (clone $ownRows)->where('sync_status', 'pending')->count(),
                'synced_percent' => $total > 0 ? round($synced / $total * 100) : 100,
                'trends' => $trends,
                'repartition' => $repartition,
            ],
        ]);
    }

    public function notifications(Request $request): JsonResponse
    {
        $collector = $request->user();
        $readAt = $collector->read_notifications_at;

        $items = SimFiche::where('collector_id', $collector->id)
            ->whereIn('status', [SimFiche::STATUS_VALIDATED, SimFiche::STATUS_REJECTED])
            ->where('reviewed_at', '>=', now()->subDays(30))
            ->with('market:id,name')
            ->orderByDesc('reviewed_at')
            ->get()
            ->map(function (SimFiche $f) {
                $validated = $f->status === SimFiche::STATUS_VALIDATED;
                return [
                    'id' => 'fiche-'.$f->id,
                    'type' => $validated ? 'validated' : 'rejected',
                    'title' => $validated ? 'Collecte validée' : 'Collecte rejetée',
                    'body' => $validated
                        ? 'Votre collecte du marché '.($f->market?->name ?? '').' a été validée'
                        : 'Votre fiche du marché '.($f->market?->name ?? '').' a été rejetée'.($f->rejection_reason ? ' : '.$f->rejection_reason : ''),
                    'at' => $f->reviewed_at?->toIso8601String(),
                ];
            })
            ->values()
            ->all();

        $now = now();
        $missing = SimMarket::where('is_active', true)
            ->whereIn('id', $collector->assigned_zones ?? [])
            ->whereNotIn('id', SimFiche::where('collector_id', $collector->id)
                ->where('iso_year', $now->isoWeekYear)
                ->where('iso_week', $now->isoWeek)
                ->where('survey_type', 'collecte')
                ->pluck('sim_market_id'))
            ->count();

        if ($missing > 0) {
            array_unshift($items, [
                'id' => 'reminder-'.$now->isoWeekYear.'-'.$now->isoWeek,
                'type' => 'reminder',
                'title' => 'Rappel collecte hebdomadaire',
                'body' => "N'oubliez pas de remplir votre fiche hebdomadaire ({$missing} marché(s) restant(s))",
                'at' => $now->copy()->startOfWeek()->toIso8601String(),
            ]);
        }

        $unread = collect($items)->filter(fn ($i) => !$readAt || Carbon::parse($i['at'])->gt($readAt))->count();

        return response()->json(['success' => true, 'data' => ['items' => $items, 'unread' => $unread]]);
    }

    public function markNotificationsRead(Request $request): JsonResponse
    {
        $collector = $request->user();
        $collector->read_notifications_at = now();
        $collector->save();

        return response()->json(['success' => true]);
    }

    public function updateProfile(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'name' => 'nullable|string|max:120',
            'phone' => 'nullable|string|max:30',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
        }

        $collector = $request->user();
        if ($request->filled('name')) {
            $collector->name = $request->name;
        }
        if ($request->filled('phone')) {
            $collector->phone = $request->phone;
        }
        $collector->save();

        $markets = SimMarket::whereIn('id', $collector->assigned_zones ?? [])->pluck('name');

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $collector->id,
                'name' => $collector->name,
                'email' => $collector->email,
                'phone' => $collector->phone,
                'markets' => $markets,
            ],
        ]);
    }
}
