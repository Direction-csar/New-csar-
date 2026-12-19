<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Direction Générale') - CSAR Platform</title>

    <!-- Favicon -->
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('images/csar-logo.png') }}">
    <link rel="icon" type="image/png" sizes="16x16" href="{{ asset('images/csar-logo.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/csar-logo.png') }}">

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap JS chargé tôt : les scripts inline des pages en dépendent -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">

    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <!-- Leaflet CSS for Map -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />

    <!-- Responsive CSS -->
    <link href="{{ asset('css/dg-responsive.css') }}" rel="stylesheet">

    <!-- Custom CSS -->
    <style>
        :root {
            --navy: #0f2741;
            --primary-color: #1e3a5f;
            --secondary-color: #2c5282;
            --success-color: #2f855a;
            --warning-color: #b7791f;
            --danger-color: #c53030;
            --info-color: #2b6cb0;
            --dark-color: #1a202c;
            --light-color: #f4f6f9;
            --gradient-primary: linear-gradient(135deg, #1e3a5f 0%, #2c5282 100%);
            --gradient-secondary: linear-gradient(135deg, #4a5568 0%, #2d3748 100%);
            --gradient-success: linear-gradient(135deg, #2f855a 0%, #38a169 100%);
            --gradient-warning: linear-gradient(135deg, #b7791f 0%, #d69e2e 100%);
            --gradient-danger: linear-gradient(135deg, #9b2c2c 0%, #c53030 100%);
            --gradient-info: linear-gradient(135deg, #2b6cb0 0%, #3182ce 100%);
            --shadow-soft: 0 10px 30px rgba(0, 0, 0, 0.1);
            --shadow-medium: 0 15px 35px rgba(0, 0, 0, 0.15);
            --shadow-strong: 0 20px 40px rgba(0, 0, 0, 0.2);
            --border-radius: 15px;
            --transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f4f6f9;
            min-height: 100vh;
            overflow-x: hidden;
        }

        /* Sidebar Modern */
        .sidebar {
            background: var(--navy);
            height: 100vh;
            position: fixed;
            top: 0;
            left: 0;
            width: 280px;
            z-index: 1000;
            transition: var(--transition);
            box-shadow: 2px 0 12px rgba(15, 39, 65, 0.15);
            display: flex;
            flex-direction: column;
        }

        .sidebar.collapsed {
            width: 80px;
        }

        .sidebar-header {
            padding: 1.25rem 1.5rem;
            border-bottom: 1px solid rgba(255,255,255,0.1);
            background: rgba(255,255,255,0.05);
            flex-shrink: 0;
        }

        .logo {
            color: white;
            font-size: 1.5rem;
            font-weight: 700;
            text-decoration: none;
            display: flex;
            align-items: center;
            transition: var(--transition);
        }

        .logo:hover {
            color: white;
            transform: scale(1.05);
        }

        .logo i {
            margin-right: 0.75rem;
            font-size: 2rem;
            background: rgba(255,255,255,0.2);
            padding: 0.5rem;
            border-radius: 12px;
            backdrop-filter: blur(10px);
        }

        .sidebar-menu {
            padding: 1rem 0;
            flex: 1 1 auto;
            overflow-y: auto;
            overflow-x: hidden;
            scrollbar-width: thin;
            scrollbar-color: rgba(255,255,255,0.25) transparent;
        }

        .sidebar-menu::-webkit-scrollbar {
            width: 5px;
        }

        .sidebar-menu::-webkit-scrollbar-track {
            background: transparent;
        }

        .sidebar-menu::-webkit-scrollbar-thumb {
            background: rgba(255,255,255,0.22);
            border-radius: 99px;
        }

        .sidebar-menu::-webkit-scrollbar-thumb:hover {
            background: rgba(255,255,255,0.4);
        }

        /* Pied de sidebar : profil + deconnexion, toujours visible */
        .sidebar-footer {
            flex-shrink: 0;
            border-top: 1px solid rgba(255,255,255,0.12);
            padding: 0.85rem 1.25rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
            background: rgba(0,0,0,0.15);
        }

        .sidebar-footer .sf-avatar {
            width: 36px;
            height: 36px;
            border-radius: 10px;
            background: linear-gradient(135deg, #1D4ED8, #3B82F6);
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 0.85rem;
            flex-shrink: 0;
        }

        .sidebar-footer .sf-user {
            flex: 1;
            min-width: 0;
            line-height: 1.25;
        }

        .sidebar-footer .sf-user b {
            display: block;
            color: #fff;
            font-size: 0.82rem;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .sidebar-footer .sf-user small {
            color: rgba(255,255,255,0.6);
            font-size: 0.7rem;
        }

        .sidebar-footer .sf-logout {
            background: rgba(255,255,255,0.1);
            border: none;
            color: #fff;
            width: 34px;
            height: 34px;
            border-radius: 9px;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: var(--transition);
            flex-shrink: 0;
        }

        .sidebar-footer .sf-logout:hover {
            background: var(--danger-color, #e53e3e);
        }

        .sidebar.collapsed .sidebar-footer .sf-user {
            display: none;
        }

        .sidebar.collapsed .sidebar-footer {
            justify-content: center;
            padding: 0.85rem 0.5rem;
        }

        .menu-item {
            margin: 0.25rem 0;
        }

        .menu-link {
            color: rgba(255,255,255,0.8);
            text-decoration: none;
            padding: 1rem 1.5rem;
            display: flex;
            align-items: center;
            transition: var(--transition);
            border-radius: 0 25px 25px 0;
            margin-right: 1rem;
            position: relative;
            overflow: hidden;
        }

        .menu-link::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.1), transparent);
            transition: left 0.5s;
        }

        .menu-link:hover::before {
            left: 100%;
        }

        .menu-link:hover {
            color: white;
            background: rgba(255,255,255,0.1);
        }

        .menu-link.active {
            color: white;
            background: rgba(255,255,255,0.2);
            box-shadow: inset 0 0 20px rgba(255,255,255,0.1);
        }

        .menu-link i {
            margin-right: 1rem;
            font-size: 1.2rem;
            width: 20px;
            text-align: center;
        }

        .sidebar.collapsed .logo-text,
        .sidebar.collapsed .menu-link span {
            display: none;
        }

        .sidebar.collapsed .menu-link {
            justify-content: center;
            margin-right: 0.5rem;
        }

        .sidebar.collapsed .menu-link i {
            margin-right: 0;
        }

        /* Main Content */
        .main-content {
            margin-left: 280px;
            transition: var(--transition);
            min-height: 100vh;
            min-width: 0;
        }

        .main-content.expanded {
            margin-left: 80px;
        }

        /* Top Bar */
        .top-bar {
            background: rgba(255,255,255,0.95);
            backdrop-filter: blur(10px);
            box-shadow: var(--shadow-soft);
            padding: 1rem 2rem;
            position: sticky;
            top: 0;
            z-index: 999;
            border-bottom: 1px solid rgba(0,0,0,0.05);
        }

        .top-bar-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        /* Cards Modern */
        .card-modern {
            background: rgba(255,255,255,0.95);
            backdrop-filter: blur(10px);
            border: none;
            border-radius: var(--border-radius);
            box-shadow: var(--shadow-soft);
            transition: var(--transition);
            overflow: hidden;
        }

        .card-modern:hover {
            box-shadow: var(--shadow-medium);
        }

        /* Icons 3D */
        .icon-3d {
            background: var(--gradient-primary);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.5rem;
            box-shadow: var(--shadow-medium);
            transition: var(--transition);
            position: relative;
            overflow: hidden;
        }

        .icon-3d::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: linear-gradient(45deg, transparent, rgba(255,255,255,0.1), transparent);
            transform: rotate(45deg);
            transition: var(--transition);
        }

        .icon-3d:hover::before {
            animation: shine 0.6s ease-in-out;
        }

        @keyframes shine {
            0% { transform: translateX(-100%) translateY(-100%) rotate(45deg); }
            100% { transform: translateX(100%) translateY(100%) rotate(45deg); }
        }

        .icon-3d:hover {
            transform: scale(1.1) rotate(5deg);
        }

        /* Stats Cards */
        .stats-card {
            background: rgba(255,255,255,0.95);
            backdrop-filter: blur(10px);
            border-radius: var(--border-radius);
            padding: 1.5rem;
            box-shadow: var(--shadow-soft);
            transition: var(--transition);
            border: 1px solid rgba(255,255,255,0.2);
            position: relative;
            overflow: hidden;
        }

        .stats-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: var(--gradient-primary);
        }

        .stats-card:hover {
            box-shadow: var(--shadow-medium);
        }

        .stats-number {
            font-size: 2.5rem;
            font-weight: 700;
            margin: 0;
            color: var(--dark-color);
        }

        .stats-label {
            color: #6c757d;
            font-size: 0.9rem;
            margin: 0;
            font-weight: 500;
        }

        /* Buttons Modern */
        .btn-modern {
            border: none;
            border-radius: 10px;
            padding: 0.75rem 1.5rem;
            font-weight: 600;
            transition: var(--transition);
            position: relative;
            overflow: hidden;
        }

        .btn-modern::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
            transition: left 0.5s;
        }

        .btn-modern:hover::before {
            left: 100%;
        }

        .btn-primary-modern {
            background: var(--gradient-primary);
            color: white;
        }

        .btn-success-modern {
            background: var(--gradient-success);
            color: white;
        }

        .btn-warning-modern {
            background: var(--gradient-warning);
            color: white;
        }

        .btn-danger-modern {
            background: var(--gradient-danger);
            color: white;
        }

        .btn-info-modern {
            background: var(--gradient-info);
            color: white;
        }

        /* Animations */
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .fade-in-up {
            animation: fadeInUp 0.6s ease-out;
        }

        /* Responsive Design */
        @media (max-width: 1200px) {
            .sidebar {
                width: 250px;
            }

            .main-content {
                margin-left: 250px;
            }
        }

        @media (max-width: 992px) {
            .sidebar {
                width: 220px;
            }

            .main-content {
                margin-left: 220px;
            }

            .stats-number {
                font-size: 2rem;
            }

            .top-bar {
                padding: 0.75rem 1rem;
            }
        }

        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
                width: 280px;
                z-index: 1050;
                transition: transform 0.3s ease;
            }

            .sidebar.show {
                transform: translateX(0);
            }

            .main-content {
                margin-left: 0;
            }

            .top-bar {
                padding: 0.5rem 1rem;
                position: sticky;
                top: 0;
                z-index: 1000;
            }

            .top-bar-content {
                flex-direction: row;
                justify-content: space-between;
                align-items: center;
            }

            .stats-number {
                font-size: 1.8rem;
            }

            .card-modern {
                margin-bottom: 1rem;
                padding: 1rem;
            }

            .btn-modern {
                padding: 0.5rem 1rem;
                font-size: 0.9rem;
            }

            .table-responsive {
                font-size: 0.85rem;
            }

            .icon-3d {
                width: 30px !important;
                height: 30px !important;
                font-size: 1rem !important;
            }

            .content-wrapper {
                padding: 1rem !important;
            }

            .menu-link {
                padding: 0.75rem 1rem;
            }

            .logo {
                font-size: 1.2rem;
            }

            .logo i {
                font-size: 1.5rem;
                padding: 0.3rem;
            }
        }

        @media (max-width: 576px) {
            .sidebar {
                width: 100%;
            }

            .content-wrapper {
                padding: 1rem !important;
            }

            .stats-number {
                font-size: 1.5rem;
            }

            .stats-card {
                padding: 1rem;
            }

            .card-modern {
                padding: 1rem;
            }

            .btn-modern {
                padding: 0.4rem 0.8rem;
                font-size: 0.8rem;
            }

            .table-responsive {
                font-size: 0.8rem;
            }

            .badge {
                font-size: 0.7rem;
            }

            .menu-link {
                padding: 0.75rem 1rem;
            }

            .logo {
                font-size: 1.2rem;
            }

            .logo i {
                font-size: 1.5rem;
                padding: 0.3rem;
            }
        }

        @media (max-width: 480px) {
            .stats-number {
                font-size: 1.3rem;
            }

            .card-modern {
                padding: 0.75rem;
            }

            .btn-modern {
                padding: 0.3rem 0.6rem;
                font-size: 0.75rem;
            }

            .table-responsive {
                font-size: 0.75rem;
            }

            .icon-3d {
                width: 25px !important;
                height: 25px !important;
                font-size: 0.8rem !important;
            }
        }

        /* Dark Mode */
        .dark-mode {
            --primary-color: #4a5568;
            --secondary-color: #2d3748;
            --success-color: #38a169;
            --warning-color: #d69e2e;
            --danger-color: #e53e3e;
            --info-color: #3182ce;
            --dark-color: #1a202c;
            --light-color: #2d3748;
        }

        .dark-mode body {
            background: linear-gradient(135deg, #1a202c 0%, #2d3748 100%);
        }

        .dark-mode .card-modern,
        .dark-mode .stats-card {
            background: rgba(45, 55, 72, 0.95);
            color: white;
        }

        .dark-mode .top-bar {
            background: rgba(26, 32, 44, 0.95);
            color: white;
        }

        .csar-logo {
            width: 34px;
            height: 34px;
            object-fit: contain;
            margin-right: 10px;
            filter: drop-shadow(0 6px 12px rgba(0,0,0,0.25));
        }
    </style>
</head>
<body>
    <div class="d-flex">
        <!-- Sidebar -->
        <div class="sidebar" id="sidebar">
            <div class="sidebar-header">
                <a href="{{ route('dg.dashboard') }}" class="logo">
                    <img
                        class="csar-logo"
                        src="{{ asset('images/csar-logo-vectoriel-01.png') }}"
                        alt="CSAR"
                        onerror="this.style.display='none';"
                    >
                    <span class="logo-text">Direction Générale</span>
                </a>
            </div>

            <nav class="sidebar-menu">
                <div class="menu-item">
                    <a href="{{ route('dg.dashboard') }}" class="menu-link {{ request()->routeIs('dg.dashboard') ? 'active' : '' }}">
                        <i class="fas fa-tachometer-alt"></i>
                        <span>Tableau de Bord</span>
                    </a>
                </div>

                <div class="menu-item">
                    <a href="{{ route('dg.demandes.index') }}" class="menu-link {{ request()->routeIs('dg.demandes.*') ? 'active' : '' }}">
                        <i class="fas fa-clipboard-list"></i>
                        <span>Demandes</span>
                    </a>
                </div>

                <div class="menu-item">
                    <a href="{{ route('dg.warehouses.index') }}" class="menu-link {{ request()->routeIs('dg.warehouses.*') ? 'active' : '' }}">
                        <i class="fas fa-warehouse"></i>
                        <span>Entrepôts</span>
                    </a>
                </div>

                <div class="menu-item">
                    <a href="{{ route('dg.stock-national') }}" class="menu-link {{ request()->routeIs('dg.stock-national') ? 'active' : '' }}">
                        <i class="fas fa-globe-africa"></i>
                        <span>Vue nationale stocks</span>
                    </a>
                </div>

                <div class="menu-item">
                    <a href="{{ route('dg.situation-stocks.index') }}" class="menu-link {{ request()->routeIs('dg.situation-stocks.*') ? 'active' : '' }}">
                        <i class="fas fa-chart-bar"></i>
                        <span>Situation des stocks</span>
                    </a>
                </div>

                <div class="menu-item">
                    <a href="{{ route('dg.personnel.index') }}" class="menu-link {{ request()->routeIs('dg.personnel.*') ? 'active' : '' }}">
                        <i class="fas fa-users"></i>
                        <span>Personnel</span>
                    </a>
                </div>

                <div class="menu-item">
                    <a href="{{ route('dg.reports.index') }}" class="menu-link {{ request()->routeIs('dg.reports.*') ? 'active' : '' }}">
                        <i class="fas fa-chart-bar"></i>
                        <span>Rapports</span>
                    </a>
                </div>

                <div class="menu-item">
                    <a href="{{ route('dg.archives.index') }}" class="menu-link {{ request()->routeIs('dg.archives.*') ? 'active' : '' }}">
                        <i class="fas fa-archive"></i>
                        <span>Archives</span>
                    </a>
                </div>

                <div class="menu-item">
                    <a href="{{ route('dg.courrier.index') }}" class="menu-link {{ request()->routeIs('dg.courrier.*') ? 'active' : '' }}">
                        <i class="fas fa-envelope-open-text"></i>
                        <span>Courrier</span>
                    </a>
                </div>

                <div class="menu-item">
                    <a href="{{ route('dg.sim.index') }}" class="menu-link {{ request()->routeIs('dg.sim.*') ? 'active' : '' }}">
                        <i class="fas fa-chart-line"></i>
                        <span>SIM</span>
                    </a>
                </div>

                <div class="menu-item">
                    <a href="{{ route('dg.donations.index') }}" class="menu-link {{ request()->routeIs('dg.donations.*') ? 'active' : '' }}">
                        <i class="fas fa-hand-holding-heart"></i>
                        <span>Donations</span>
                    </a>
                </div>

                <div class="menu-item">
                    <a href="#" class="menu-link" onclick="toggleDarkMode()">
                        <i class="fas fa-moon"></i>
                        <span>Mode Sombre</span>
                    </a>
                </div>
            </nav>

            <div class="sidebar-footer">
                <div class="sf-avatar">{{ strtoupper(mb_substr(auth()->user()->name ?? 'DG', 0, 2)) }}</div>
                <div class="sf-user">
                    <b>{{ auth()->user()->name ?? 'Direction Générale' }}</b>
                    <small>Direction Générale</small>
                </div>
                <button type="button" class="sf-logout" title="Déconnexion" onclick="event.preventDefault(); document.getElementById('logout-form').submit();">
                    <i class="fas fa-sign-out-alt"></i>
                </button>
            </div>
        </div>

        <!-- Main Content -->
        <div class="main-content" id="mainContent">
            <!-- Top Bar -->
            <div class="top-bar">
                <div class="top-bar-content">
                    <div class="d-flex align-items-center">
                        <button class="btn btn-outline-primary btn-sm me-3" id="sidebarToggle">
                            <i class="fas fa-bars"></i>
                        </button>
                        <h1 class="h4 mb-0">@yield('page-title', 'Direction Générale')</h1>
                    </div>

                    <div class="d-flex align-items-center gap-3">
                        <!-- Notifications — flux réel en base, rafraîchi automatiquement -->
                        <div class="dropdown">
                            <button class="btn btn-outline-primary btn-sm position-relative" data-bs-toggle="dropdown" aria-label="Notifications" id="dgNotifBell">
                                <i class="fas fa-bell"></i>
                                <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" id="dgNotifBadge" style="display:none">0</span>
                            </button>
                            <div class="dropdown-menu dropdown-menu-end" style="min-width: 340px; max-width: 92vw;" id="dgNotifMenu">
                                <div class="dropdown-header d-flex justify-content-between align-items-center">
                                    <span>Notifications</span>
                                    <a href="{{ route('dg.notifications.index') }}" class="small text-decoration-none">Tout voir</a>
                                </div>
                                <div id="dgNotifList" style="max-height: 360px; overflow-y: auto;">
                                    <div class="dropdown-item-text text-muted small text-center py-3">
                                        <i class="fas fa-circle-notch fa-spin"></i> Chargement…
                                    </div>
                                </div>
                            </div>
                        </div>
                        <script>
                        (function () {
                            var feedUrl = @json(route('dg.notifications.feed'));
                            var openBase = @json(url('dg/notifications'));
                            var badge = document.getElementById('dgNotifBadge');
                            var list = document.getElementById('dgNotifList');
                            function esc(s) { var d = document.createElement('div'); d.textContent = s == null ? '' : s; return d.innerHTML; }
                            function render(data) {
                                var count = data.unread_count || 0;
                                badge.style.display = count > 0 ? 'inline-block' : 'none';
                                badge.textContent = count > 99 ? '99+' : count;
                                if (!data.notifications || !data.notifications.length) {
                                    list.innerHTML = '<div class="dropdown-item-text text-muted small text-center py-4"><i class="fas fa-bell-slash d-block mb-2" style="font-size:1.4rem;opacity:.4"></i>Aucune notification</div>';
                                    return;
                                }
                                list.innerHTML = data.notifications.map(function (n) {
                                    return '<a class="dropdown-item d-flex align-items-start py-2" href="' + openBase + '/' + n.id + '/open" style="white-space:normal;' + (n.read ? 'opacity:.65' : 'background:#f0f7fd') + '">' +
                                        '<i class="fas ' + esc(n.icon || 'fa-bell') + ' me-2 mt-1" style="color:' + (n.read ? '#6c757d' : '#1D4ED8') + '"></i>' +
                                        '<span class="small flex-grow-1"><strong>' + esc(n.title) + '</strong><br><span class="text-muted">' + esc(n.message) + '</span><br><small class="text-muted">' + esc(n.time_ago || '') + '</small></span>' +
                                        (n.read ? '' : '<span class="ms-1 mt-1 rounded-circle" style="width:8px;height:8px;background:#1D4ED8;flex-shrink:0"></span>') +
                                    '</a>';
                                }).join('');
                            }
                            function refresh() {
                                fetch(feedUrl, { headers: { 'Accept': 'application/json' } })
                                    .then(function (r) { return r.ok ? r.json() : null; })
                                    .then(function (d) { if (d) render(d); })
                                    .catch(function () {});
                            }
                            refresh();
                            setInterval(refresh, 30000);
                        })();
                        </script>

                        <!-- User Menu -->
                        <div class="dropdown">
                            <button class="btn btn-outline-primary btn-sm dropdown-toggle" data-bs-toggle="dropdown">
                                <i class="fas fa-user-circle me-1"></i>
                                <span class="d-none d-sm-inline">{{ auth()->user()->name ?? 'DG' }}</span>
                            </button>
                            <div class="dropdown-menu dropdown-menu-end">
                                <a class="dropdown-item" href="{{ route('dg.logout') }}" onclick="event.preventDefault(); document.getElementById('logout-form').submit();">
                                    <i class="fas fa-sign-out-alt me-2"></i>Déconnexion
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Content -->
            <div class="content-wrapper p-4">
                @yield('content')
            </div>
        </div>
    </div>

    <!-- Logout Form -->
    <form id="logout-form" action="{{ route('dg.logout') }}" method="POST" style="display: none;">
        @csrf
    </form>

    <!-- Bootstrap JS -->

    <!-- Leaflet JS -->
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

    <!-- Custom JS -->
    <script>
        // Dark mode toggle
        function toggleDarkMode() {
            document.body.classList.toggle('dark-mode');
            localStorage.setItem('darkMode', document.body.classList.contains('dark-mode'));
        }

        // Load dark mode preference
        if (localStorage.getItem('darkMode') === 'true') {
            document.body.classList.add('dark-mode');
        }

        // Auto-hide alerts
        setTimeout(function() {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(function(alert) {
                const bsAlert = new bootstrap.Alert(alert);
                bsAlert.close();
            });
        }, 5000);

        // Real-time stats update
        function updateStats() {
            fetch('{{ route("dg.api.realtime") }}')
                .then(response => response.json())
                .then(data => {
                    // Update stats cards
                    document.querySelectorAll('[data-stat]').forEach(element => {
                        const statKey = element.getAttribute('data-stat');
                        if (data[statKey] !== undefined) {
                            element.textContent = data[statKey];
                        }
                    });
                })
                .catch(error => console.error('Error updating stats:', error));
        }

        // Update stats every 30 seconds
        setInterval(updateStats, 30000);

        // Add fade-in animation to cards
        document.addEventListener('DOMContentLoaded', function() {
            const cards = document.querySelectorAll('.card-modern, .stats-card');
            cards.forEach((card, index) => {
                card.style.animationDelay = `${index * 0.1}s`;
                card.classList.add('fade-in-up');
            });
        });

        // Mobile sidebar toggle
        function toggleMobileSidebar() {
            const sidebar = document.getElementById('sidebar');
            const mainContent = document.getElementById('mainContent');

            if (window.innerWidth <= 768) {
                sidebar.classList.toggle('show');
                // Add overlay for mobile
                if (sidebar.classList.contains('show')) {
                    const overlay = document.createElement('div');
                    overlay.id = 'sidebar-overlay';
                    overlay.style.cssText = `
                        position: fixed;
                        top: 0;
                        left: 0;
                        width: 100%;
                        height: 100%;
                        background: rgba(0,0,0,0.5);
                        z-index: 1040;
                        transition: opacity 0.3s ease;
                    `;
                    overlay.addEventListener('click', closeMobileSidebar);
                    document.body.appendChild(overlay);
                    // Prevent body scroll when sidebar is open
                    document.body.style.overflow = 'hidden';
                } else {
                    closeMobileSidebar();
                }
            } else {
                sidebar.classList.toggle('collapsed');
                mainContent.classList.toggle('expanded');
            }
        }

        function closeMobileSidebar() {
            const sidebar = document.getElementById('sidebar');
            const overlay = document.getElementById('sidebar-overlay');
            sidebar.classList.remove('show');
            if (overlay) {
                overlay.remove();
            }
            // Restore body scroll
            document.body.style.overflow = '';
        }

        // Add event listener for sidebar toggle
        document.getElementById('sidebarToggle').addEventListener('click', toggleMobileSidebar);

        // Close sidebar on window resize
        window.addEventListener('resize', function() {
            if (window.innerWidth > 768) {
                closeMobileSidebar();
            }
        });

        // Handle window resize for responsive adjustments
        window.addEventListener('resize', function() {
            const sidebar = document.getElementById('sidebar');
            const mainContent = document.getElementById('mainContent');

            if (window.innerWidth <= 768) {
                sidebar.classList.remove('collapsed');
                mainContent.classList.remove('expanded');
            }
        });

        // Close sidebar when clicking outside on mobile
        document.addEventListener('click', function(event) {
            const sidebar = document.getElementById('sidebar');
            const sidebarToggle = document.getElementById('sidebarToggle');

            if (window.innerWidth <= 768 &&
                sidebar.classList.contains('show') &&
                !sidebar.contains(event.target) &&
                !sidebarToggle.contains(event.target)) {
                closeMobileSidebar();
            }
        });

        // Handle escape key to close sidebar
        document.addEventListener('keydown', function(event) {
            if (event.key === 'Escape') {
                closeMobileSidebar();
            }
        });
    </script>

    @yield('scripts')
</body>
</html>
