<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @php
        $simTitle = trim(preg_replace('/^SIM\s*[—-]\s*/u', '', $__env->yieldContent('title', 'Tableau de bord')));
        $simUser = auth('admin')->user() ?? auth()->user();
        $simIsPrivileged = in_array($simUser?->role, ['admin', 'super_admin', 'dg', 'directeur_general'], true);
        try {
            $simPending = \Illuminate\Support\Facades\Schema::hasTable('sim_fiches')
                ? \App\Models\SimFiche::where('status', 'submitted')->count() : 0;
            $simCountCollecte = \Illuminate\Support\Facades\Schema::hasTable('sim_fiches')
                ? \App\Models\SimFiche::where('survey_type', 'collecte')->count() : 0;
            $simCountConso = \Illuminate\Support\Facades\Schema::hasTable('sim_fiches')
                ? \App\Models\SimFiche::where('survey_type', 'consommation')->count() : 0;
        } catch (\Throwable $e) {
            $simPending = $simCountCollecte = $simCountConso = 0;
        }
        $isActive = fn (string ...$patterns) => request()->routeIs(...$patterns);
        $inFiches = request()->routeIs('admin.sim.fiches.*');
        $inSettings = request()->routeIs('admin.sim.regions*', 'admin.sim.departments*', 'admin.sim.categories*', 'admin.sim.products*', 'admin.sim.access-requests*', 'admin.sim.settings', 'admin.sim.live', 'admin.sim.markets.geo*');
        $initials = collect(explode(' ', trim($simUser?->name ?? 'SIM')))->filter()->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->take(2)->implode('');
    @endphp
    <title>{{ $simTitle }} - SIM CSAR</title>

    <link rel="icon" type="image/png" href="{{ asset('images/csar-logo.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <style>
        :root {
            --sim-900: #0a4a22; --sim-800: #0e5f2c; --sim-700: #14803c; --sim-600: #1a9a49;
            --sim-100: #e6f4ea; --sim-50: #f2faf5;
            --sim-yellow: #f4c20d; --sim-red: #d62718;
            --sim-bg: #f3f6f4; --sim-text: #1f2d27; --sim-muted: #6b7a72; --sim-border: #e3ebe6;
            --sim-sidebar: 232px;
        }
        * { box-sizing: border-box; }
        body { font-family: 'Inter', system-ui, sans-serif; background: var(--sim-bg); color: var(--sim-text); margin: 0; font-size: .92rem; }
        .sim-flag { position: fixed; top: 0; left: 0; right: 0; height: 4px; z-index: 1100; background: linear-gradient(90deg, #00853f 0 33.3%, var(--sim-yellow) 33.3% 66.6%, var(--sim-red) 66.6%); }

        .sim-sidebar { position: fixed; top: 4px; left: 0; bottom: 0; width: var(--sim-sidebar); background: linear-gradient(180deg, var(--sim-800), var(--sim-900)); color: #fff; z-index: 1050; display: flex; flex-direction: column; overflow-y: auto; transition: transform .25s; box-shadow: 4px 0 18px rgba(0,0,0,.12); }
        .sim-brand { display: flex; align-items: center; gap: .7rem; padding: 1rem 1rem .9rem; border-bottom: 1px solid rgba(255,255,255,.1); }
        .sim-brand img { width: 44px; height: 44px; border-radius: 50%; background: #fff; padding: 2px; }
        .sim-brand small { display: block; font-size: .56rem; letter-spacing: .08em; color: var(--sim-yellow); font-weight: 700; text-transform: uppercase; line-height: 1.2; }
        .sim-brand strong { display: block; font-size: 1.02rem; font-weight: 800; line-height: 1.2; }
        .sim-brand span { font-size: .68rem; color: rgba(255,255,255,.7); }
        .sim-nav { padding: .4rem .65rem 1rem; flex: 1; }
        .sim-nav-title { font-size: .62rem; letter-spacing: .12em; text-transform: uppercase; color: var(--sim-yellow); font-weight: 800; padding: .95rem .6rem .35rem; }
        .sim-link { display: flex; align-items: center; gap: .65rem; padding: .55rem .7rem; border-radius: 10px; color: rgba(255,255,255,.92); text-decoration: none; font-weight: 600; font-size: .85rem; margin-bottom: 2px; border: 1px solid transparent; }
        .sim-link i.ico { width: 18px; text-align: center; color: var(--sim-yellow); }
        .sim-link:hover { background: rgba(255,255,255,.08); color: #fff; }
        .sim-link.active { background: rgba(255,255,255,.14); border-color: var(--sim-yellow); color: #fff; }
        .sim-link .chev { margin-left: auto; font-size: .68rem; transition: transform .2s; }
        .sim-link[aria-expanded="true"] .chev { transform: rotate(-90deg); }
        .sim-pill { margin-left: auto; background: rgba(255,255,255,.22); border-radius: 999px; padding: 0 .45rem; font-size: .66rem; font-weight: 700; }
        .sim-pill.gold { background: var(--sim-yellow); color: var(--sim-900); }
        .sim-sub { margin: 0 0 .3rem .5rem; padding: .35rem .35rem .35rem .5rem; background: rgba(0,0,0,.14); border-radius: 12px; }
        .sim-sub .sim-link { font-size: .8rem; padding: .45rem .6rem; font-weight: 500; }
        .sim-sub-title { font-size: .6rem; letter-spacing: .1em; text-transform: uppercase; color: rgba(255,255,255,.55); padding: .4rem .6rem .15rem; font-weight: 700; }

        .sim-main { margin-left: var(--sim-sidebar); padding-top: 4px; min-height: 100vh; display: flex; flex-direction: column; transition: margin .25s; }
        .sim-topbar { display: flex; align-items: center; gap: .9rem; padding: .7rem 1.4rem; background: #fff; border-bottom: 1px solid var(--sim-border); position: sticky; top: 4px; z-index: 1000; }
        .sim-burger { border: 1px solid var(--sim-border); background: var(--sim-50); color: var(--sim-800); border-radius: 10px; width: 40px; height: 40px; }
        .sim-topbar .kicker { font-size: .62rem; letter-spacing: .1em; text-transform: uppercase; color: var(--sim-700); font-weight: 800; }
        .sim-topbar h1 { font-size: 1.02rem; font-weight: 800; margin: 0; color: var(--sim-900); }
        .sim-topbar .grow { flex: 1; }
        .sim-btn-ghost { border: 1px solid var(--sim-border); background: #fff; color: var(--sim-800); border-radius: 999px; padding: .38rem .9rem; font-weight: 700; font-size: .8rem; text-decoration: none; }
        .sim-btn-ghost:hover { background: var(--sim-50); color: var(--sim-900); }
        .sim-user { display: flex; align-items: center; gap: .6rem; border: 1px solid var(--sim-border); border-radius: 999px; padding: .25rem .8rem .25rem .3rem; background: #fff; cursor: pointer; }
        .sim-avatar { width: 32px; height: 32px; border-radius: 50%; background: var(--sim-700); color: #fff; font-weight: 800; display: grid; place-items: center; font-size: .78rem; }
        .sim-user b { display: block; font-size: .8rem; line-height: 1.1; }
        .sim-user small { color: var(--sim-muted); font-size: .66rem; }

        .sim-content { padding: 1.2rem 1.4rem 2rem; flex: 1; }
        .sim-footer { padding: .9rem 1.4rem; border-top: 1px solid var(--sim-border); background: #fff; color: var(--sim-muted); font-size: .78rem; }
        .sim-footer b { color: var(--sim-900); }

        .sim-card { background: #fff; border: 1px solid var(--sim-border); border-radius: 16px; box-shadow: 0 1px 3px rgba(10,74,34,.05); }
        .sim-card-pad { padding: 1.1rem 1.25rem; }
        .sim-hero { background: linear-gradient(120deg, #eef8f1, #f9fcf9); border: 1px solid var(--sim-border); border-left: 4px solid var(--sim-yellow); border-radius: 18px; padding: 1.1rem 1.4rem; margin-bottom: 1rem; display: flex; gap: 1rem; align-items: center; flex-wrap: wrap; }
        .sim-hero .kicker { font-size: .66rem; letter-spacing: .1em; text-transform: uppercase; color: var(--sim-700); font-weight: 800; }
        .sim-hero h2 { font-size: 1.35rem; font-weight: 800; margin: .1rem 0 .2rem; color: var(--sim-900); }
        .sim-hero p { margin: 0; color: var(--sim-muted); font-size: .85rem; }
        .sim-hero .grow { flex: 1; min-width: 240px; }
        .sim-stats { display: flex; gap: .6rem; flex-wrap: wrap; }
        .sim-stat { background: #fff; border: 1px solid var(--sim-border); border-radius: 14px; padding: .55rem 1rem; text-align: center; min-width: 84px; }
        .sim-stat b { display: block; font-size: 1.3rem; font-weight: 800; color: var(--sim-900); line-height: 1.2; }
        .sim-stat span { font-size: .62rem; letter-spacing: .08em; text-transform: uppercase; color: var(--sim-muted); font-weight: 700; }

        .sim-btn { display: inline-flex; align-items: center; gap: .4rem; background: var(--sim-700); color: #fff; border: 0; border-radius: 10px; padding: .5rem 1rem; font-weight: 700; font-size: .84rem; text-decoration: none; cursor: pointer; }
        .sim-btn:hover { background: var(--sim-800); color: #fff; }
        .sim-btn.gold { background: var(--sim-yellow); color: var(--sim-900); }
        .sim-btn.gold:hover { background: #e0b00b; color: var(--sim-900); }
        .sim-btn.light { background: #fff; color: var(--sim-800); border: 1px solid var(--sim-border); }
        .sim-btn.light:hover { background: var(--sim-50); }
        .sim-btn.danger { background: #fff; color: var(--sim-red); border: 1px solid #f3c6c1; }
        .sim-btn.sm { padding: .3rem .65rem; font-size: .76rem; border-radius: 8px; }

        .sim-tabs { display: flex; gap: .45rem; flex-wrap: wrap; margin-bottom: 1rem; }
        .sim-tab { display: inline-flex; align-items: center; gap: .4rem; padding: .42rem .9rem; border-radius: 999px; border: 1px solid var(--sim-border); background: #fff; color: var(--sim-text); text-decoration: none; font-weight: 600; font-size: .8rem; }
        .sim-tab.active { background: var(--sim-800); color: #fff; border-color: var(--sim-800); }
        .sim-tab .n { background: var(--sim-100); color: var(--sim-800); border-radius: 999px; padding: 0 .45rem; font-size: .68rem; font-weight: 800; }
        .sim-tab.active .n { background: rgba(255,255,255,.2); color: #fff; }

        .sim-table { width: 100%; border-collapse: separate; border-spacing: 0; }
        .sim-table thead th { background: var(--sim-800); color: #fff; font-size: .68rem; letter-spacing: .06em; text-transform: uppercase; padding: .65rem .8rem; white-space: nowrap; font-weight: 700; }
        .sim-table thead th:first-child { border-top-left-radius: 10px; } .sim-table thead th:last-child { border-top-right-radius: 10px; }
        .sim-table tbody td { padding: .6rem .8rem; border-bottom: 1px solid var(--sim-border); vertical-align: middle; font-size: .84rem; }
        .sim-table tbody tr:hover { background: var(--sim-50); }
        .sim-table .num { text-align: right; font-variant-numeric: tabular-nums; }
        .sim-scroll { overflow-x: auto; }
        .sim-week { background: var(--sim-100); color: var(--sim-800); border-radius: 999px; padding: .1rem .55rem; font-size: .72rem; font-weight: 700; white-space: nowrap; }
        .sim-status { border-radius: 999px; padding: .15rem .6rem; font-size: .66rem; font-weight: 800; letter-spacing: .04em; text-transform: uppercase; white-space: nowrap; }
        .sim-status.draft { background: #e9edf0; color: #55636b; }
        .sim-status.pending { background: #fdf1d4; color: #946200; }
        .sim-status.ok { background: #dcf5e4; color: #0e6b30; }
        .sim-status.ko { background: #fde2df; color: #b3261e; }
        .sim-ico-btn { width: 30px; height: 30px; border-radius: 8px; border: 1px solid var(--sim-border); background: #fff; display: inline-grid; place-items: center; color: var(--sim-800); text-decoration: none; font-size: .78rem; cursor: pointer; padding: 0; }
        .sim-ico-btn:hover { background: var(--sim-100); }
        .sim-ico-btn.del { color: var(--sim-red); border-color: #f3c6c1; }
        .sim-ico-btn.ok { color: #0e6b30; border-color: #b7e4c7; }
        .sim-filters label { font-size: .62rem; letter-spacing: .08em; text-transform: uppercase; color: var(--sim-muted); font-weight: 800; margin-bottom: .2rem; display: block; }
        .sim-filters .form-control, .sim-filters .form-select { border-radius: 10px; font-size: .84rem; border-color: var(--sim-border); }
        .sim-avatar-sm { width: 30px; height: 30px; border-radius: 50%; background: var(--sim-100); color: var(--sim-800); display: inline-grid; place-items: center; font-weight: 800; font-size: .68rem; flex-shrink: 0; }

        .pagination .page-link { color: var(--sim-800); border-radius: 8px; margin: 0 2px; border-color: var(--sim-border); }
        .pagination .active .page-link { background: var(--sim-700); border-color: var(--sim-700); color: #fff; }

        @media (max-width: 991px) {
            .sim-sidebar { transform: translateX(-100%); }
            .sim-main { margin-left: 0; }
            body.sim-open .sim-sidebar { transform: none; }
            .sim-user div { display: none; }
        }
    </style>
    @stack('styles')
</head>
<body>
    <div class="sim-flag"></div>

    <aside class="sim-sidebar" id="simSidebar">
        <div class="sim-brand">
            <img src="{{ asset('images/csar-logo.png') }}" alt="CSAR">
            <div>
                <small>République du Sénégal</small>
                <strong>SIM CSAR</strong>
                <span>Sécurité alimentaire</span>
            </div>
        </div>

        <nav class="sim-nav">
            <div class="sim-nav-title">Accueil</div>
            <a class="sim-link {{ $isActive('admin.sim.dashboard') ? 'active' : '' }}" href="{{ route('admin.sim.dashboard') }}"><i class="fas fa-gauge-high ico"></i>Tableau de bord</a>
            <a class="sim-link {{ $isActive('admin.sim.map') ? 'active' : '' }}" href="{{ route('admin.sim.map') }}"><i class="fas fa-map-location-dot ico"></i>Carte des marchés</a>

            <div class="sim-nav-title">Données des marchés</div>
            <a class="sim-link {{ $inFiches ? 'active' : '' }}" data-bs-toggle="collapse" href="#navFiches" role="button" aria-expanded="{{ $inFiches ? 'true' : 'false' }}">
                <i class="fas fa-mobile-screen ico"></i>Fiches de collecte
                @if($simPending > 0)<span class="sim-pill gold">{{ $simPending }}</span>@endif
                <i class="fas fa-chevron-left chev"></i>
            </a>
            <div class="collapse sim-sub {{ $inFiches ? 'show' : '' }}" id="navFiches">
                <div class="sim-sub-title">Relevés mobile</div>
                <a class="sim-link {{ request()->routeIs('admin.sim.fiches.releves') && request('type', 'collecte') === 'collecte' ? 'active' : '' }}" href="{{ route('admin.sim.fiches.releves', ['type' => 'collecte']) }}"><i class="fas fa-tag ico"></i>Fiche enquête collecte<span class="sim-pill">{{ $simCountCollecte }}</span></a>
                <a class="sim-link {{ request()->routeIs('admin.sim.fiches.releves') && request('type') === 'consommation' ? 'active' : '' }}" href="{{ route('admin.sim.fiches.releves', ['type' => 'consommation']) }}"><i class="fas fa-tag ico"></i>Fiche enquête consommation<span class="sim-pill">{{ $simCountConso }}</span></a>
                <div class="sim-sub-title">Gestion</div>
                <a class="sim-link {{ $isActive('admin.sim.fiches.index', 'admin.sim.fiches.show', 'admin.sim.fiches.edit') ? 'active' : '' }}" href="{{ route('admin.sim.fiches.index') }}"><i class="fas fa-list ico"></i>Toutes les fiches</a>
                <a class="sim-link {{ $isActive('admin.sim.fiches.create') ? 'active' : '' }}" href="{{ route('admin.sim.fiches.create') }}"><i class="fas fa-plus ico"></i>Nouvelle fiche</a>
                <a class="sim-link {{ $isActive('admin.sim.fiches.exports') ? 'active' : '' }}" href="{{ route('admin.sim.fiches.exports') }}"><i class="fas fa-file-export ico"></i>Export Excel / PDF</a>
            </div>
            <a class="sim-link {{ $isActive('admin.sim-reports.*') ? 'active' : '' }}" href="{{ route('admin.sim-reports.index') }}"><i class="fas fa-newspaper ico"></i>Publications SIM</a>

            <div class="sim-nav-title">Développement</div>
            @if(in_array(auth()->user()?->role, ['admin', 'super_admin'], true))
            <a class="sim-link {{ $isActive('admin.sim.api') ? 'active' : '' }}" href="{{ route('admin.sim.api') }}"><i class="fas fa-plug ico"></i>API REST</a>
            @endif

            <div class="sim-nav-title">Affectations</div>
            <a class="sim-link {{ $isActive('admin.sim.affectations*', 'admin.sim.assignments*') ? 'active' : '' }}" href="{{ route('admin.sim.affectations') }}"><i class="fas fa-diagram-project ico"></i>Affectation marchés<span class="sim-pill gold">SIM</span></a>
            <a class="sim-link {{ $isActive('admin.sim.collectors*') ? 'active' : '' }}" href="{{ route('admin.sim.collectors') }}"><i class="fas fa-mobile-screen-button ico"></i>Enquêteurs (mobile)</a>
            <a class="sim-link {{ $isActive('admin.sim.markets', 'admin.sim.markets.edit') ? 'active' : '' }}" href="{{ route('admin.sim.markets') }}"><i class="fas fa-store ico"></i>Marchés</a>

            <div class="sim-nav-title">Administration</div>
            <a class="sim-link {{ $isActive('admin.sim.accounts*') ? 'active' : '' }}" href="{{ route('admin.sim.accounts') }}"><i class="fas fa-users-gear ico"></i>Comptes utilisateurs</a>
            <a class="sim-link {{ $inSettings ? 'active' : '' }}" data-bs-toggle="collapse" href="#navSettings" role="button" aria-expanded="{{ $inSettings ? 'true' : 'false' }}">
                <i class="fas fa-gears ico"></i>Paramétrage<i class="fas fa-chevron-left chev"></i>
            </a>
            <div class="collapse sim-sub {{ $inSettings ? 'show' : '' }}" id="navSettings">
                <a class="sim-link {{ $isActive('admin.sim.settings') ? 'active' : '' }}" href="{{ route('admin.sim.settings') }}"><i class="fas fa-sliders ico"></i>Vue d'ensemble</a>
                <a class="sim-link {{ $isActive('admin.sim.regions*') ? 'active' : '' }}" href="{{ route('admin.sim.regions') }}"><i class="fas fa-earth-africa ico"></i>Régions</a>
                <a class="sim-link {{ $isActive('admin.sim.departments*') ? 'active' : '' }}" href="{{ route('admin.sim.departments') }}"><i class="fas fa-landmark ico"></i>Départements</a>
                <a class="sim-link {{ $isActive('admin.sim.categories*') ? 'active' : '' }}" href="{{ route('admin.sim.categories') }}"><i class="fas fa-layer-group ico"></i>Catégories</a>
                <a class="sim-link {{ $isActive('admin.sim.products*') ? 'active' : '' }}" href="{{ route('admin.sim.products') }}"><i class="fas fa-wheat-awn ico"></i>Produits</a>
                <a class="sim-link {{ $isActive('admin.sim.markets.geo*') ? 'active' : '' }}" href="{{ route('admin.sim.markets.geo') }}"><i class="fas fa-location-crosshairs ico"></i>Géolocalisation</a>
                <a class="sim-link {{ $isActive('admin.sim.live') ? 'active' : '' }}" href="{{ route('admin.sim.live') }}"><i class="fas fa-satellite-dish ico"></i>Suivi temps réel</a>
                <a class="sim-link {{ $isActive('admin.sim.access-requests*') ? 'active' : '' }}" href="{{ route('admin.sim.access-requests') }}"><i class="fas fa-key ico"></i>Demandes d'accès</a>
            </div>
        </nav>
    </aside>

    <div class="sim-main">
        <header class="sim-topbar">
            <button class="sim-burger" type="button" id="simBurger" aria-label="Menu"><i class="fas fa-bars"></i></button>
            <div>
                <div class="kicker">SIM CSAR · République du Sénégal</div>
                <h1>{{ $simTitle }}</h1>
            </div>
            <div class="grow"></div>
            <a href="{{ route('admin.sim.map') }}" class="sim-btn-ghost"><i class="fas fa-map-location-dot me-1"></i>Carte</a>
            <div class="dropdown">
                <div class="sim-user" data-bs-toggle="dropdown" aria-expanded="false">
                    <div class="sim-avatar">{{ $initials }}</div>
                    <div>
                        <b>{{ $simUser?->name }}</b>
                        <small>{{ $simUser?->role === 'sim_admin' ? 'Administrateur SIM' : 'Admin général' }}</small>
                    </div>
                    <i class="fas fa-chevron-down" style="font-size:.6rem"></i>
                </div>
                <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                    @if($simIsPrivileged)
                        <li><a class="dropdown-item" href="{{ route('admin.dashboard') }}"><i class="fas fa-arrow-left me-2"></i>Administration CSAR</a></li>
                        <li><hr class="dropdown-divider"></li>
                    @endif
                    <li>
                        <form method="POST" action="{{ route('admin.logout') }}">@csrf
                            <button class="dropdown-item text-danger" type="submit"><i class="fas fa-right-from-bracket me-2"></i>Déconnexion</button>
                        </form>
                    </li>
                </ul>
            </div>
        </header>

        <main class="sim-content">
            @yield('content')
        </main>

        <footer class="sim-footer"><b>CSAR — Cellule Études et Information</b> · Système d'Information sur les Marchés (SIM) Sénégal</footer>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script>
        document.getElementById('simBurger').addEventListener('click', function () { document.body.classList.toggle('sim-open'); });
        document.querySelector('.sim-main').addEventListener('click', function () { document.body.classList.remove('sim-open'); });
    </script>
    @stack('scripts')
</body>
</html>
