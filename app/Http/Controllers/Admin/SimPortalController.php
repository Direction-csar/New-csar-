<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SimCollector;
use App\Models\SimDataAccessRequest;
use App\Models\SimDepartment;
use App\Models\SimFiche;
use App\Models\SimMarket;
use App\Models\SimMobileCollection;
use App\Models\SimProduct;
use App\Models\SimProductCategory;
use App\Models\SimRegion;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class SimPortalController extends Controller
{
    private const MONTHS = ['Janv.', 'Févr.', 'Mars', 'Avr.', 'Mai', 'Juin', 'Juil.', 'Août', 'Sept.', 'Oct.', 'Nov.', 'Déc.'];
    private const MONTH_NAMES = [1 => 'Janvier', 2 => 'Février', 3 => 'Mars', 4 => 'Avril', 5 => 'Mai', 6 => 'Juin', 7 => 'Juillet', 8 => 'Août', 9 => 'Septembre', 10 => 'Octobre', 11 => 'Novembre', 12 => 'Décembre'];
    private const ACCOUNT_ROLES = ['sim_admin' => 'Administrateur SIM', 'responsable' => 'Superviseur SIM', 'agent' => 'Agent SIM'];

    public function dashboard(Request $request)
    {
        $year = $request->integer('year') ?: (int) now()->year;
        $month = $request->integer('month') ?: (int) now()->month;
        $now = now();

        $weekFiches = SimFiche::where('iso_year', $now->isoWeekYear)->where('iso_week', $now->isoWeek);
        $kpis = [
            'week_label' => 'Semaine ' . $now->isoWeek . '/' . $now->isoWeekYear,
            'week_fiches' => (clone $weekFiches)->count(),
            'markets_covered' => (clone $weekFiches)->whereNotNull('sim_market_id')->distinct()->count('sim_market_id'),
            'markets_total' => SimMarket::where('is_active', true)->count(),
            'to_validate' => SimFiche::where('status', SimFiche::STATUS_SUBMITTED)->count(),
            'products' => SimProduct::where('is_active', true)->count(),
        ];

        $flagship = $this->flagshipProducts();
        $ids = $flagship->pluck('id')->all();

        $validated = fn () => DB::table('sim_mobile_collections as r')
            ->join('sim_fiches as f', 'f.id', '=', 'r.fiche_id')
            ->where('f.status', SimFiche::STATUS_VALIDATED);

        $rowsYear = $ids ? $validated()->whereIn('r.product_id', $ids)->whereYear('r.collection_date', $year)
            ->get(['r.product_id', 'r.collection_date', 'r.retail_price']) : collect();

        $cards = $flagship->map(function ($p) use ($rowsYear, $month) {
            $values = $rowsYear->where('product_id', $p->id)->filter(fn ($r) => (int) date('n', strtotime($r->collection_date)) === $month && $r->retail_price !== null);

            return ['name' => $p->name, 'unit' => $p->unit ?: 'kg', 'avg' => $values->isEmpty() ? null : round($values->avg('retail_price'))];
        })->values();

        $palette = ['#7c3aed', '#16a34a', '#f59e0b', '#0ea5e9', '#a855f7'];
        $datasets = $flagship->values()->map(function ($p, $i) use ($rowsYear, $palette) {
            $byMonth = $rowsYear->where('product_id', $p->id)->filter(fn ($r) => $r->retail_price !== null)
                ->groupBy(fn ($r) => (int) date('n', strtotime($r->collection_date)));

            return [
                'label' => $p->name,
                'data' => collect(range(1, 12))->map(fn ($m) => isset($byMonth[$m]) ? round($byMonth[$m]->avg('retail_price')) : null)->all(),
                'borderColor' => $palette[$i % 5], 'backgroundColor' => $palette[$i % 5], 'spanGaps' => false, 'tension' => .3, 'pointRadius' => 4,
            ];
        })->all();

        $categoryRows = $validated()
            ->join('sim_products as p', 'p.id', '=', 'r.product_id')
            ->join('sim_product_categories as c', 'c.id', '=', 'p.sim_product_category_id')
            ->whereYear('r.collection_date', $year)
            ->selectRaw('c.name as category, AVG(NULLIF(r.price,0)) as producteur, AVG(r.retail_price) as detail, AVG(r.wholesale_price) as gros')
            ->groupBy('c.name')->orderBy('c.name')->get();

        return view('admin.sim.dashboard', [
            'kpis' => $kpis,
            'cards' => $cards,
            'year' => $year,
            'month' => $month,
            'monthName' => self::MONTH_NAMES[$month] ?? '',
            'monthNames' => self::MONTH_NAMES,
            'years' => range((int) $now->year, (int) $now->year - 4),
            'lineData' => ['labels' => self::MONTHS, 'datasets' => $datasets],
            'categoryData' => [
                'labels' => $categoryRows->pluck('category'),
                'datasets' => [
                    ['label' => 'Producteur', 'data' => $categoryRows->map(fn ($r) => $r->producteur ? round($r->producteur) : null), 'backgroundColor' => '#166534'],
                    ['label' => 'Détail', 'data' => $categoryRows->map(fn ($r) => $r->detail ? round($r->detail) : null), 'backgroundColor' => '#ca8a04'],
                    ['label' => 'Gros', 'data' => $categoryRows->map(fn ($r) => $r->gros ? round($r->gros) : null), 'backgroundColor' => '#2563eb'],
                ],
            ],
            'latest' => SimFiche::with(['market', 'collector'])->latest('collected_on')->latest('id')->limit(8)->get(),
            'ficheTotal' => SimFiche::count(),
        ]);
    }

    public function map()
    {
        $markets = SimMarket::where('is_active', true)->with('department.region')->orderBy('name')->get();

        $prices = DB::table('sim_mobile_collections as r')
            ->join('sim_fiches as f', 'f.id', '=', 'r.fiche_id')
            ->join('sim_products as p', 'p.id', '=', 'r.product_id')
            ->where('f.status', SimFiche::STATUS_VALIDATED)
            ->whereNotNull('r.retail_price')
            ->orderByDesc('r.collection_date')
            ->get(['r.market_id', 'p.name', 'r.retail_price', 'r.collection_date'])
            ->groupBy('market_id')
            ->map(fn ($rows) => $rows->unique('name')->take(8)->map(fn ($r) => ['product' => $r->name, 'price' => (int) round($r->retail_price), 'date' => $r->collection_date])->values());

        $data = $markets->map(fn ($m) => [
            'id' => $m->id,
            'name' => $m->name,
            'commune' => $m->commune,
            'department' => $m->department?->name,
            'region' => $m->department?->region?->name ?? '—',
            'type' => $m->market_type,
            'day' => $m->market_day,
            'lat' => $m->latitude !== null ? (float) $m->latitude : null,
            'lng' => $m->longitude !== null ? (float) $m->longitude : null,
            'prices' => $prices[$m->id] ?? [],
        ])->values();

        return view('admin.sim.map', [
            'markets' => $data,
            'regions' => $data->pluck('region')->unique()->sort()->values(),
        ]);
    }

    public function apiDocs(Request $request)
    {
        if (!in_array($request->user()?->role, ['admin', 'super_admin'], true)) {
            abort(403, "L'API REST est réservée à l'administrateur général.");
        }

        $labels = [
            'login' => ['Authentification', 'Connexion enquêteur : jeton Bearer pour les routes protégées.'],
            'logout' => ['Authentification', ''],
            'profile' => ['Authentification', ''],
            'markets' => ['Référentiels', 'Catalogue pour préremplir le questionnaire mobile (marchés, produits, catégories).'],
            'products' => ['Référentiels', ''],
            'product-categories' => ['Référentiels', ''],
        ];
        $groupInfo = [
            'Authentification' => ['icon' => 'fa-key', 'text' => 'Connexion enquêteur → jeton Bearer pour les routes protégées.'],
            'Référentiels' => ['icon' => 'fa-database', 'text' => 'Catalogue CSAR pour préremplir le questionnaire mobile (marchés, produits, catégories).'],
            'Fiches de collecte' => ['icon' => 'fa-mobile-screen', 'text' => 'Cœur du questionnaire : envoi des prix et quantités depuis le mobile vers le web.'],
        ];

        $groups = [];
        foreach (Route::getRoutes() as $route) {
            $name = (string) $route->getName();
            if (!str_starts_with($name, 'mobile.api.v1.') || str_contains($route->uri(), 'distribution')) {
                continue;
            }
            $short = Str::after($name, 'mobile.api.v1.');
            $group = $labels[$short][0] ?? 'Fiches de collecte';
            $public = !in_array('auth:sanctum', $route->gatherMiddleware(), true);
            $groups[$group][] = [
                'method' => collect($route->methods())->first(fn ($m) => !in_array($m, ['HEAD'], true)),
                'uri' => '/' . $route->uri(),
                'name' => $short,
                'public' => $public,
            ];
        }

        $order = array_keys($groupInfo);
        $groups = collect($groups)->sortBy(fn ($_, $k) => array_search($k, $order, true))->all();
        $total = collect($groups)->flatten(1)->count();
        $public = collect($groups)->flatten(1)->where('public', true)->count();

        return view('admin.sim.api', [
            'groups' => $groups,
            'groupInfo' => $groupInfo,
            'total' => $total,
            'public' => $public,
            'baseUrl' => rtrim($request->getSchemeAndHttpHost(), '/'),
        ]);
    }

    public function settings()
    {
        $has = fn (string $table) => Schema::hasTable($table);

        return view('admin.sim.settings', [
            'cards' => [
                ['route' => 'admin.sim.regions', 'icon' => 'fa-earth-africa', 'title' => 'Régions', 'count' => $has('sim_regions') ? SimRegion::count() : 0, 'text' => 'Découpage régional du réseau de marchés.'],
                ['route' => 'admin.sim.departments', 'icon' => 'fa-landmark', 'title' => 'Départements', 'count' => $has('sim_departments') ? SimDepartment::count() : 0, 'text' => 'Rattachement des marchés aux départements.'],
                ['route' => 'admin.sim.categories', 'icon' => 'fa-layer-group', 'title' => 'Catégories de produits', 'count' => $has('sim_product_categories') ? SimProductCategory::count() : 0, 'text' => 'Familles de produits suivies par le SIM.'],
                ['route' => 'admin.sim.products', 'icon' => 'fa-wheat-awn', 'title' => 'Produits', 'count' => $has('sim_products') ? SimProduct::count() : 0, 'text' => 'Catalogue des produits relevés sur les marchés.'],
                ['route' => 'admin.sim.markets.geo', 'icon' => 'fa-location-crosshairs', 'title' => 'Géolocalisation des marchés', 'count' => SimMarket::whereNotNull('latitude')->count(), 'text' => 'Coordonnées GPS utilisées par la carte.'],
                ['route' => 'admin.sim.live', 'icon' => 'fa-satellite-dish', 'title' => 'Suivi temps réel', 'count' => null, 'text' => 'Position des enquêteurs sur le terrain.'],
                ['route' => 'admin.sim.access-requests', 'icon' => 'fa-key', 'title' => "Demandes d'accès aux données", 'count' => $has('sim_data_access_requests') ? SimDataAccessRequest::where('status', 'pending')->count() : 0, 'text' => 'Demandes externes en attente de décision.'],
            ],
            'flagship' => $this->flagshipProducts(),
        ]);
    }

    public function affectations(Request $request)
    {
        $collectors = SimCollector::orderBy('name')->get();
        $selected = $collectors->firstWhere('id', $request->integer('collector')) ?? $collectors->first();
        $markets = SimMarket::where('is_active', true)->with('department.region')->orderBy('name')->get();

        $assignedAll = $collectors->flatMap(fn ($c) => $c->assigned_zones ?? [])->map(fn ($id) => (int) $id)->unique();

        return view('admin.sim.affectations', [
            'collectors' => $collectors,
            'selected' => $selected,
            'markets' => $markets,
            'selectedIds' => collect($selected?->assigned_zones ?? [])->map(fn ($id) => (int) $id)->all(),
            'stats' => [
                'collectors' => $collectors->count(),
                'markets' => $markets->count(),
                'regions' => $markets->pluck('department.region.name')->filter()->unique()->count(),
                'orphans' => $markets->whereNotIn('id', $assignedAll)->count(),
            ],
        ]);
    }

    public function saveAffectations(Request $request, SimCollector $collector)
    {
        $data = $request->validate([
            'markets' => 'nullable|array',
            'markets.*' => 'integer|exists:sim_markets,id',
        ]);

        $collector->update(['assigned_zones' => collect($data['markets'] ?? [])->map(fn ($id) => (int) $id)->unique()->values()->all()]);

        return redirect()->route('admin.sim.affectations', ['collector' => $collector->id])
            ->with('success', "Affectation enregistrée pour {$collector->name}.");
    }

    public function toggleCollector(SimCollector $collector)
    {
        $collector->update(['status' => $collector->status === 'active' ? 'inactive' : 'active']);

        return back()->with('success', "Compte de {$collector->name} " . ($collector->status === 'active' ? 'activé' : 'désactivé') . '.');
    }

    public function resetCollectorPassword(Request $request, SimCollector $collector)
    {
        $data = $request->validate(['password' => 'required|string|min:6|confirmed']);
        $collector->update(['password_hash' => password_hash($data['password'], PASSWORD_BCRYPT)]);
        $collector->tokens()->delete();

        return back()->with('success', "Mot de passe de {$collector->name} réinitialisé.");
    }

    public function accounts(Request $request)
    {
        $query = User::whereIn('role', array_keys(self::ACCOUNT_ROLES));
        if ($request->filled('search')) {
            $term = '%' . $request->string('search') . '%';
            $query->where(fn ($q) => $q->where('name', 'like', $term)->orWhere('email', 'like', $term));
        }

        return view('admin.sim.accounts', [
            'users' => $query->orderBy('name')->paginate(20)->withQueryString(),
            'roles' => $this->assignableRoles(),
            'roleLabels' => self::ACCOUNT_ROLES,
            'total' => User::whereIn('role', array_keys(self::ACCOUNT_ROLES))->count(),
            'active' => User::whereIn('role', array_keys(self::ACCOUNT_ROLES))->where('is_active', true)->count(),
        ]);
    }

    public function storeAccount(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email',
            'phone' => 'nullable|string|max:20',
            'role' => ['required', Rule::in(array_keys($this->assignableRoles()))],
            'password' => 'required|string|min:8|confirmed',
        ]);

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'password' => Hash::make($data['password']),
            'is_active' => true,
        ]);
        $user->role = $data['role'];
        $user->save();

        return redirect()->route('admin.sim.accounts')->with('success', "Compte {$user->name} créé.");
    }

    public function updateAccount(Request $request, User $user)
    {
        $this->guardManagedUser($user);

        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => 'nullable|string|max:20',
            'role' => ['required', Rule::in(array_keys($this->assignableRoles()))],
        ]);

        $user->fill(['name' => $data['name'], 'email' => $data['email'], 'phone' => $data['phone'] ?? null]);
        $user->role = $data['role'];
        $user->save();

        return redirect()->route('admin.sim.accounts')->with('success', 'Compte mis à jour.');
    }

    public function toggleAccount(User $user)
    {
        $this->guardManagedUser($user);
        abort_if($user->id === auth()->id(), 422, 'Vous ne pouvez pas désactiver votre propre compte.');

        $user->update(['is_active' => !$user->is_active]);

        return back()->with('success', "Compte de {$user->name} " . ($user->is_active ? 'activé' : 'désactivé') . '.');
    }

    public function resetAccountPassword(Request $request, User $user)
    {
        $this->guardManagedUser($user);
        $data = $request->validate(['password' => 'required|string|min:8|confirmed']);
        $user->update(['password' => Hash::make($data['password'])]);

        return back()->with('success', "Mot de passe de {$user->name} réinitialisé.");
    }

    private function assignableRoles(): array
    {
        $actor = auth()->user();
        $privileged = in_array($actor?->role, ['admin', 'super_admin', 'dg', 'directeur_general'], true);

        return $privileged ? self::ACCOUNT_ROLES : array_diff_key(self::ACCOUNT_ROLES, ['sim_admin' => true]);
    }

    private function guardManagedUser(User $user): void
    {
        abort_unless(array_key_exists($user->role, $this->assignableRoles()), 403, 'Ce compte ne relève pas de votre périmètre.');
    }

    private function flagshipProducts()
    {
        if (!Schema::hasTable('sim_products')) {
            return collect();
        }

        $products = SimProduct::where('is_active', true)->orderBy('display_order')->orderBy('name')->get(['id', 'name', 'unit']);

        return collect(config('sim.flagship_keywords', []))
            ->map(fn ($kw) => $products->first(fn ($p) => str_contains(mb_strtolower($p->name), $kw)))
            ->filter()->unique('id')->values();
    }
}
