<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Espace ' . strtoupper($portalLabel ?? 'CSAR')) - CSAR Stocks</title>
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('images/csar-logo.png') }}">
    <link rel="icon" type="image/png" sizes="16x16" href="{{ asset('images/csar-logo.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/csar-logo.png') }}">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap JS chargé tôt : les scripts inline des pages en dépendent -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <link rel="stylesheet" href="{{ asset('css/stock-portal.css') }}">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    @yield('styles')
    @stack('styles')
</head>
<body>
@php
    $portal = $portal ?? $direction ?? 'dtl';
    $portalLabel = $portalLabel ?? $directionLabel ?? match($portal) {
        'dg' => 'Direction Générale',
        'inspecteur' => 'Portail Inspecteur',
        'magasinier' => 'Portail Magasinier',
        'controle' => 'Gestion du contrôle',
        default => 'DTL — Pilotage',
    };
    $currentRoute = request()->route()?->getName() ?? '';
    $user = Auth::guard($portal)->user() ?? Auth::user();
    $logoutRoute = $logoutRoute ?? ($portal . '.logout');
    $dashboardRoute = $dashboardRoute ?? ($portal . '.dashboard');
@endphp

<aside class="sidebar" id="sb">
    <div class="sb-brand">
        <div class="logo"><img src="{{ asset('images/csar-logo.png') }}" alt="CSAR"></div>
        <div class="t"><strong>{{ $portalLabel }}</strong><small>Gestion des stocks</small></div>
    </div>
    <nav class="sb-nav">
        @yield('sidebar')
        <a class="sb-link {{ $currentRoute === $dashboardRoute || str_ends_with($currentRoute, '.dashboard') ? 'active' : '' }}" href="{{ route($dashboardRoute) }}">
            <i class="fas fa-tachometer-alt"></i><span class="lbl">Tableau de bord</span>
        </a>
        @if($portal !== 'inspecteur' && Route::has($portal . '.stock-operations.index'))
        <a class="sb-link {{ str_contains($currentRoute, 'stock-operations.index') || str_contains($currentRoute, 'stock-operations.show') || str_contains($currentRoute, 'stock-operations.create') ? 'active' : '' }}" href="{{ route($portal . '.stock-operations.index') }}">
            <i class="fas fa-dolly"></i><span class="lbl">Opérations de stock</span>
        </a>
        @if(Route::has($portal . '.stock-operations.pending'))
        <a class="sb-link {{ str_contains($currentRoute, 'stock-operations.pending') ? 'active' : '' }}" href="{{ route($portal . '.stock-operations.pending') }}">
            <i class="fas fa-clock"></i><span class="lbl">Mouvements en attente</span>
        </a>
        @endif
        @endif
        @if($portal === 'dg')
        <div class="sb-section">Pilotage national</div>
        @if(Route::has('dg.stock-national'))
        <a class="sb-link {{ str_contains($currentRoute, 'stock-national') ? 'active' : '' }}" href="{{ route('dg.stock-national') }}">
            <i class="fas fa-globe-africa"></i><span class="lbl">Vue nationale des stocks</span>
        </a>
        @endif
        @if(Route::has('dg.situation-stocks.index'))
        <a class="sb-link {{ str_contains($currentRoute, 'situation-stocks') ? 'active' : '' }}" href="{{ route('dg.situation-stocks.index') }}">
            <i class="fas fa-chart-pie"></i><span class="lbl">Situation des stocks</span>
        </a>
        @endif
        @if(Route::has('dg.stock-operations.create'))
        <a class="sb-link {{ str_contains($currentRoute, 'stock-operations.create') ? 'active' : '' }}" href="{{ route('dg.stock-operations.create') }}">
            <i class="fas fa-plus-circle"></i><span class="lbl">Nouvelle instruction</span>
        </a>
        @endif
        @elseif($portal === 'dtl')
        <div class="sb-section">Pilotage DTL</div>
        @if(Route::has('dtl.demandes.index'))
        <a class="sb-link {{ str_contains($currentRoute, 'dtl.demandes') ? 'active' : '' }}" href="{{ route('dtl.demandes.index') }}">
            <i class="fas fa-inbox"></i><span class="lbl">Dossiers approuvés</span>
        </a>
        @endif
        @elseif($portal === 'controle')
        <div class="sb-section">Centralisation nationale</div>
        @if(Route::has('controle.operations.index'))
        <a class="sb-link {{ str_contains($currentRoute, 'controle.operations') ? 'active' : '' }}" href="{{ route('controle.operations.index') }}">
            <i class="fas fa-stream"></i><span class="lbl">Suivi des instructions</span>
        </a>
        @endif
        @if(Route::has('controle.inspections.index'))
        <a class="sb-link {{ str_contains($currentRoute, 'inspections') ? 'active' : '' }}" href="{{ route('controle.inspections.index') }}">
            <i class="fas fa-user-shield"></i><span class="lbl">Suivi des inspections</span>
        </a>
        @endif
        @if(Route::has('controle.mouvements.index'))
        <a class="sb-link {{ str_contains($currentRoute, 'mouvements') && !request('mtype') ? 'active' : '' }}" href="{{ route('controle.mouvements.index') }}">
            <i class="fas fa-dolly"></i><span class="lbl">Mouvements de stock</span>
        </a>
        <a class="sb-link {{ request('mtype') === 'entree' ? 'active' : '' }}" href="{{ route('controle.mouvements.index') }}?mtype=entree">
            <i class="fas fa-arrow-circle-down"></i><span class="lbl">Suivi des entrées</span>
        </a>
        <a class="sb-link {{ request('mtype') === 'sortie' ? 'active' : '' }}" href="{{ route('controle.mouvements.index') }}?mtype=sortie">
            <i class="fas fa-arrow-circle-up"></i><span class="lbl">Suivi des sorties</span>
        </a>
        <a class="sb-link {{ request('mtype') === 'transfert' ? 'active' : '' }}" href="{{ route('controle.mouvements.index') }}?mtype=transfert">
            <i class="fas fa-exchange-alt"></i><span class="lbl">Suivi des transferts</span>
        </a>
        <a class="sb-link {{ request('mtype') === 'ajustement' ? 'active' : '' }}" href="{{ route('controle.mouvements.index') }}?mtype=ajustement">
            <i class="fas fa-clipboard-check"></i><span class="lbl">Inventaires &amp; ajustements</span>
        </a>
        @endif
        @if(Route::has('controle.anomalies.index'))
        <a class="sb-link {{ str_contains($currentRoute, 'anomalies') ? 'active' : '' }}" href="{{ route('controle.anomalies.index') }}">
            <i class="fas fa-exclamation-triangle"></i><span class="lbl">Anomalies</span>
        </a>
        @endif
        @if(Route::has('controle.historique.index'))
        <a class="sb-link {{ str_contains($currentRoute, 'historique') ? 'active' : '' }}" href="{{ route('controle.historique.index') }}">
            <i class="fas fa-history"></i><span class="lbl">Historique</span>
        </a>
        @endif
        @elseif($portal === 'inspecteur')
        <div class="sb-section">Gestion du contrôle</div>
        @if(Route::has('inspecteur.stock-operations.index'))
        <a class="sb-link {{ str_contains($currentRoute, 'stock-operations.index') && !request('status') ? 'active' : '' }}" href="{{ route('inspecteur.stock-operations.index') }}">
            <i class="fas fa-tasks"></i><span class="lbl">Missions affectées</span>
        </a>
        <a class="sb-link {{ request('status') === 'a_transmettre' ? 'active' : '' }}" href="{{ route('inspecteur.stock-operations.index') }}?status=affectee_inspecteur">
            <i class="fas fa-share-square"></i><span class="lbl">Instructions à transmettre</span>
        </a>
        @endif
        @if(Route::has('inspecteur.stock-operations.pending'))
        <a class="sb-link {{ str_contains($currentRoute, 'stock-operations.pending') ? 'active' : '' }}" href="{{ route('inspecteur.stock-operations.pending') }}">
            <i class="fas fa-clipboard-check"></i><span class="lbl">Opérations à contrôler</span>
        </a>
        @endif
        @if(Route::has('inspecteur.stock-operations.index'))
        <a class="sb-link {{ request('status') === 'verifiee' ? 'active' : '' }}" href="{{ route('inspecteur.stock-operations.index') }}?status=verifiee">
            <i class="fas fa-check-double"></i><span class="lbl">Opérations vérifiées</span>
        </a>
        <a class="sb-link {{ request('status') === 'rejetee' ? 'active' : '' }}" href="{{ route('inspecteur.stock-operations.index') }}?status=rejetee">
            <i class="fas fa-times-circle"></i><span class="lbl">Opérations rejetées</span>
        </a>
        <a class="sb-link {{ request('status') === 'anomalie' ? 'active' : '' }}" href="{{ route('inspecteur.stock-operations.index') }}?status=anomalie">
            <i class="fas fa-exclamation-triangle"></i><span class="lbl">Anomalies</span>
        </a>
        @endif
        @if(Route::has('inspecteur.magasins.index'))
        <a class="sb-link {{ str_contains($currentRoute, 'magasins') ? 'active' : '' }}" href="{{ route('inspecteur.magasins.index') }}">
            <i class="fas fa-warehouse"></i><span class="lbl">Magasins affectés</span>
        </a>
        @endif
        @if(Route::has('courrier.inspecteur.index'))
        <a class="sb-link {{ str_contains($currentRoute, 'courrier.inspecteur') ? 'active' : '' }}" href="{{ route('courrier.inspecteur.index') }}">
            <i class="fas fa-envelope-open-text"></i><span class="lbl">Courriers affectés</span>
        </a>
        @endif
        @if(Route::has('inspecteur.missions.index'))
        <a class="sb-link {{ str_contains($currentRoute, 'missions') ? 'active' : '' }}" href="{{ route('inspecteur.missions.index') }}">
            <i class="fas fa-route"></i><span class="lbl">Missions terrain</span>
        </a>
        @endif
        @elseif($portal === 'magasinier')
        <div class="sb-section">Gestion quotidienne</div>
        @if(Route::has('magasinier.warehouses.index'))
        <a class="sb-link {{ str_contains($currentRoute, 'warehouses') || str_contains($currentRoute, 'magasins') ? 'active' : '' }}" href="{{ route('magasinier.warehouses.index') }}">
            <i class="fas fa-warehouse"></i><span class="lbl">Mes magasins</span>
        </a>
        @endif
        @if(Route::has('magasinier.transferts.create'))
        <a class="sb-link {{ str_contains($currentRoute, 'transferts') ? 'active' : '' }}" href="{{ route('magasinier.transferts.create') }}">
            <i class="fas fa-exchange-alt"></i><span class="lbl">Nouveau transfert</span>
        </a>
        @endif
        @if(Route::has('magasinier.inventaires.create'))
        <a class="sb-link {{ str_contains($currentRoute, 'inventaires') ? 'active' : '' }}" href="{{ route('magasinier.inventaires.create') }}">
            <i class="fas fa-clipboard-check"></i><span class="lbl">Nouvel inventaire</span>
        </a>
        @endif
        @if(Route::has('magasinier.missions.index'))
        <a class="sb-link {{ str_contains($currentRoute, 'missions') ? 'active' : '' }}" href="{{ route('magasinier.missions.index') }}">
            <i class="fas fa-route"></i><span class="lbl">Missions de sortie</span>
        </a>
        @endif
        @endif
        @if($portal === 'dg' && Route::has('dg.demandes.index'))
        <a class="sb-link {{ str_contains($currentRoute, 'dg.demandes') ? 'active' : '' }}" href="{{ route('dg.demandes.index') }}">
            <i class="fas fa-clipboard-list"></i><span class="lbl">Demandes</span>
        </a>
        @endif
        @if($portal === 'dg' && Route::has('dg.map'))
        <a class="sb-link {{ str_contains($currentRoute, 'dg.map') ? 'active' : '' }}" href="{{ route('dg.map') }}">
            <i class="fas fa-map-marked-alt"></i><span class="lbl">Carte interactive</span>
        </a>
        @endif
        @if(in_array($portal, ['dg', 'dtl']))
        <div class="sb-section">Organisation</div>
        @if(Route::has($portal . '.inspector-assignments.index'))
        <a class="sb-link {{ str_contains($currentRoute, 'inspector-assignments') || str_contains($currentRoute, 'inspecteur-affectations') ? 'active' : '' }}" href="{{ route($portal . '.inspector-assignments.index') }}">
            <i class="fas fa-user-shield"></i><span class="lbl">Affectations inspecteurs</span>
        </a>
        @endif
        @if(Route::has($portal . '.stock-staff.index'))
        <a class="sb-link {{ str_contains($currentRoute, 'stock-staff') || str_contains($currentRoute, 'personnel-stock') ? 'active' : '' }}" href="{{ route($portal . '.stock-staff.index') }}">
            <i class="fas fa-users-gear"></i><span class="lbl">Personnel stock</span>
        </a>
        @endif
        @endif
        @if(Route::has($portal . '.stock-reports.index'))
        <div class="sb-section">Statistiques</div>
        <a class="sb-link {{ str_contains($currentRoute, 'stock-reports') ? 'active' : '' }}" href="{{ route($portal . '.stock-reports.index') }}">
            <i class="fas fa-chart-bar"></i><span class="lbl">Rapports &amp; exports</span>
        </a>
        @endif
        @yield('sidebar-extra')
        @if(Route::has($portal . '.notifications.index'))
        <div class="sb-section">Suivi</div>
        <a class="sb-link {{ str_contains($currentRoute, 'notifications') ? 'active' : '' }}" href="{{ route($portal . '.notifications.index') }}">
            <i class="fas fa-bell"></i><span class="lbl">Notifications</span>
        </a>
        @endif
    </nav>
    <div class="sb-user">
        <div class="sb-avatar">{{ strtoupper(substr($user->name ?? 'U', 0, 2)) }}</div>
        <div class="u"><b>{{ $user->name ?? 'Utilisateur' }}</b><small>{{ $user->email ?? '' }}</small></div>
        <form method="POST" action="{{ route($logoutRoute) }}" style="margin:0">
            @csrf
            <button type="submit" class="sb-toggle" title="Déconnexion" style="border:none;background:none;cursor:pointer"><i class="fas fa-sign-out-alt"></i></button>
        </form>
        <button class="sb-toggle" id="sbCollapse" title="Réduire le menu"><i class="fas fa-chevron-left"></i></button>
    </div>
</aside>

<div class="main" id="mn">
    <div class="topbar">
        <button type="button" class="icon-btn nav-toggle" id="navToggle" aria-label="Menu"><i class="fas fa-bars"></i></button>
        <div>
            <h1>@yield('page-title', 'Tableau de bord')</h1>
            <div class="crumb">@yield('breadcrumb', 'CSAR › ' . $portalLabel)</div>
        </div>
        <div class="right">
            <span class="refresh"><span class="dot"></span> @yield('refresh-label', 'Dernière actualisation : ' . now()->format('d/m/Y H:i'))</span>
            @if(Route::has($portal . '.notifications.feed'))
            <div class="notif-wrapper" id="notifWrapper">
                <button type="button" class="icon-btn notif-bell" id="notifBell" aria-label="Notifications" style="position:relative;border:none;background:none;cursor:pointer;font-size:1.1rem;color:#4a5568;padding:6px 8px">
                    <i class="fas fa-bell"></i>
                    <span class="notif-badge" id="notifBadge" style="display:none;position:absolute;top:-2px;right:-4px;background:#e53e3e;color:#fff;border-radius:999px;font-size:.62rem;font-weight:700;min-width:17px;height:17px;line-height:17px;text-align:center;padding:0 4px">0</span>
                </button>
                <div class="notif-dropdown" id="notifDropdown" style="display:none;position:absolute;right:0;top:calc(100% + 8px);width:360px;max-width:90vw;background:#fff;border:1px solid #e2e8f0;border-radius:12px;box-shadow:0 10px 30px rgba(0,0,0,.14);z-index:1050;overflow:hidden">
                    <div style="padding:.7rem 1rem;border-bottom:1px solid #edf2f7;display:flex;justify-content:space-between;align-items:center">
                        <strong style="font-size:.9rem">Notifications</strong>
                        <a href="{{ route($portal . '.notifications.index') }}" style="font-size:.78rem;color:#1a5f9e;text-decoration:none">Tout voir</a>
                    </div>
                    <div id="notifList" style="max-height:380px;overflow-y:auto">
                        <div style="padding:1.5rem;text-align:center;color:#a0aec0;font-size:.85rem">
                            <i class="fas fa-circle-notch fa-spin"></i> Chargement…
                        </div>
                    </div>
                </div>
            </div>
            @endif
            <div class="avatar-top">{{ strtoupper(substr($user->name ?? 'U', 0, 2)) }}</div>
        </div>
    </div>

    <div class="content">
        @if(session('success'))
            <div class="alert-strip alert-info"><i class="fas fa-check-circle"></i><div>{{ session('success') }}</div></div>
        @endif
        @if(session('error'))
            <div class="alert-strip alert-danger"><i class="fas fa-exclamation-circle"></i><div>{{ session('error') }}</div></div>
        @endif
        @yield('content')
    </div>
</div>


<script>
    (function(){
        var sb=document.getElementById('sb'),mn=document.getElementById('mn');
        if(localStorage.getItem('sb-collapsed')==='1'){sb.classList.add('collapsed');mn.classList.add('expanded');}
        var collapseBtn=document.getElementById('sbCollapse');
        if(collapseBtn){collapseBtn.addEventListener('click',function(){
            sb.classList.toggle('collapsed');mn.classList.toggle('expanded');
            localStorage.setItem('sb-collapsed',sb.classList.contains('collapsed')?'1':'0');
        });}
        var navToggle=document.getElementById('navToggle');
        if(navToggle){navToggle.addEventListener('click',function(){sb.classList.toggle('open');});}
        document.addEventListener('keydown',function(e){if(e.key==='Escape'){sb.classList.remove('open');}});
    })();
</script>
@if(Route::has($portal . '.notifications.feed'))
<script>
(function () {
    var feedUrl = @json(route($portal . '.notifications.feed'));
    var indexUrl = @json(route($portal . '.notifications.index'));
    var openBase = @json(url($portal . '/notifications'));
    var bell = document.getElementById('notifBell');
    var badge = document.getElementById('notifBadge');
    var dropdown = document.getElementById('notifDropdown');
    var list = document.getElementById('notifList');
    if (!bell) return;

    function esc(s) { var d = document.createElement('div'); d.textContent = s == null ? '' : s; return d.innerHTML; }

    function render(data) {
        var count = data.unread_count || 0;
        if (count > 0) {
            badge.style.display = 'block';
            badge.textContent = count > 99 ? '99+' : count;
        } else {
            badge.style.display = 'none';
        }
        if (!data.notifications || !data.notifications.length) {
            list.innerHTML = '<div style="padding:2rem;text-align:center;color:#a0aec0"><i class="fas fa-bell-slash" style="font-size:1.6rem;opacity:.4;display:block;margin-bottom:.5rem"></i><span style="font-size:.85rem">Aucune notification</span></div>';
            return;
        }
        list.innerHTML = data.notifications.map(function (n) {
            var bg = n.read ? '#fff' : '#f0f7fd';
            var color = n.read ? '#718096' : '#1a5f9e';
            var inner = '<div style="display:flex;gap:.65rem;padding:.65rem 1rem;background:' + bg + ';border-bottom:1px solid #f0f4f8;cursor:pointer" data-nid="' + n.id + '" class="notif-item">' +
                '<span style="flex-shrink:0;width:32px;height:32px;border-radius:50%;background:' + (n.read ? '#edf2f7' : '#dbeefb') + ';color:' + color + ';display:inline-flex;align-items:center;justify-content:center;font-size:.8rem"><i class="fas ' + esc(n.icon || 'fa-bell') + '"></i></span>' +
                '<div style="flex:1;min-width:0">' +
                    '<div style="font-size:.82rem;font-weight:' + (n.read ? '500' : '700') + ';color:' + (n.read ? '#4a5568' : '#1a202c') + '">' + esc(n.title) + '</div>' +
                    '<div style="font-size:.76rem;color:#718096;white-space:nowrap;overflow:hidden;text-overflow:ellipsis">' + esc(n.message) + '</div>' +
                    '<div style="font-size:.7rem;color:#a0aec0;margin-top:2px">' + esc(n.time_ago || '') + '</div>' +
                '</div>' +
                (n.read ? '' : '<span style="flex-shrink:0;width:8px;height:8px;border-radius:50%;background:#1a5f9e;margin-top:8px"></span>') +
            '</div>';
            return inner;
        }).join('');
    }

    function refresh() {
        fetch(feedUrl, { headers: { 'Accept': 'application/json' } })
            .then(function (r) { return r.ok ? r.json() : null; })
            .then(function (data) { if (data) render(data); })
            .catch(function () {});
    }

    bell.addEventListener('click', function (e) {
        e.stopPropagation();
        dropdown.style.display = dropdown.style.display === 'none' ? 'block' : 'none';
    });
    document.addEventListener('click', function (e) {
        if (!document.getElementById('notifWrapper').contains(e.target)) dropdown.style.display = 'none';
    });
    list.addEventListener('click', function (e) {
        var item = e.target.closest('.notif-item');
        if (item) window.location.href = openBase + '/' + item.dataset.nid + '/open';
    });

    refresh();
    setInterval(refresh, 30000);
})();
</script>
@endif
@yield('scripts')
@stack('scripts')
</body>
</html>
