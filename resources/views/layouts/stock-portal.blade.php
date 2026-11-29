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
        'inspecteur' => 'Gestion du contrôle',
        'magasinier' => 'Portail Magasinier',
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
        <a class="sb-link {{ str_contains($currentRoute, 'stock-operations.index') || str_contains($currentRoute, 'stock-operations.show') || str_contains($currentRoute, 'stock-operations.create') ? 'active' : '' }}" href="{{ route($portal . '.stock-operations.index') }}">
            <i class="fas fa-dolly"></i><span class="lbl">Opérations de stock</span>
        </a>
        @if(Route::has($portal . '.stock-operations.pending'))
        <a class="sb-link {{ str_contains($currentRoute, 'stock-operations.pending') ? 'active' : '' }}" href="{{ route($portal . '.stock-operations.pending') }}">
            <i class="fas fa-clock"></i><span class="lbl">Mouvements en attente</span>
        </a>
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
        @elseif($portal === 'inspecteur')
        <div class="sb-section">Contrôle terrain</div>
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

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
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
@yield('scripts')
@stack('scripts')
</body>
</html>
