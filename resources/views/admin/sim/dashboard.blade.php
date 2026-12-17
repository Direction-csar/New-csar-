@extends('layouts.sim')

@section('title', 'SIM — Tableau de bord')

@section('content')
@include('admin.sim.partials.flash')

<div class="row g-3 mb-3">
    <div class="col-6 col-lg-3"><div class="sim-card sim-card-pad d-flex align-items-center gap-3"><span class="sim-kpi-ico" style="background:#16a34a"><i class="fas fa-calendar-week"></i></span><div><div class="sim-kpi-label">{{ $kpis['week_label'] }}</div><div class="sim-kpi-val">{{ $kpis['week_fiches'] }} <small>fiches</small></div></div></div></div>
    <div class="col-6 col-lg-3"><div class="sim-card sim-card-pad d-flex align-items-center gap-3"><span class="sim-kpi-ico" style="background:#0ea5e9"><i class="fas fa-store"></i></span><div><div class="sim-kpi-label">Marchés couverts</div><div class="sim-kpi-val">{{ $kpis['markets_covered'] }} <small>/{{ $kpis['markets_total'] }}</small></div></div></div></div>
    <div class="col-6 col-lg-3"><div class="sim-card sim-card-pad d-flex align-items-center gap-3"><span class="sim-kpi-ico" style="background:#d97706"><i class="fas fa-hourglass-half"></i></span><div><div class="sim-kpi-label">À valider</div><div class="sim-kpi-val">{{ $kpis['to_validate'] }}</div></div></div></div>
    <div class="col-6 col-lg-3"><div class="sim-card sim-card-pad d-flex align-items-center gap-3"><span class="sim-kpi-ico" style="background:#7c3aed"><i class="fas fa-seedling"></i></span><div><div class="sim-kpi-label">Produits</div><div class="sim-kpi-val">{{ $kpis['products'] }}</div></div></div></div>
</div>

<div class="sim-card sim-card-pad mb-3">
    <form method="GET" class="d-flex flex-wrap align-items-center gap-3 justify-content-between">
        <div>
            <h2 class="h6 fw-bold mb-0" style="color:var(--sim-900)">Prix moyens des produits phares — {{ $monthName }} {{ $year }}</h2>
            <small class="text-muted">Prix de détail moyens des fiches validées sur la période</small>
        </div>
        <div class="d-flex gap-2 sim-filters">
            <div><label>Année</label><select name="year" class="form-select form-select-sm" onchange="this.form.submit()">@foreach($years as $y)<option value="{{ $y }}" @selected($y == $year)>{{ $y }}</option>@endforeach</select></div>
            <div><label>Mois</label><select name="month" class="form-select form-select-sm" onchange="this.form.submit()">@foreach($monthNames as $n => $label)<option value="{{ $n }}" @selected($n == $month)>{{ $label }}</option>@endforeach</select></div>
        </div>
    </form>
</div>

@php $cardColors = ['#7c3aed', '#16a34a', '#f59e0b', '#0ea5e9', '#a855f7']; @endphp
<div class="row g-3 mb-3">
    @forelse($cards as $i => $c)
        <div class="col-6 col-md"><div class="sim-price" style="background: linear-gradient(135deg, {{ $cardColors[$i % 5] }}, {{ $cardColors[$i % 5] }}cc)">
            <div class="n">{{ mb_strtoupper($c['name']) }}</div>
            <div class="v">@if($c['avg'] !== null){{ number_format($c['avg'], 0, ',', ' ') }} <small>FCFA/{{ $c['unit'] }}</small>@else<span style="font-size:1.1rem">—</span>@endif</div>
            <div class="p">{{ $c['avg'] !== null ? 'Mois utilisé : ' . $monthName . ' ' . $year : 'Aucune fiche validée sur la période' }}</div>
        </div></div>
    @empty
        <div class="col-12"><div class="sim-card sim-card-pad text-muted">Aucun produit phare repéré dans le catalogue. Les mots-clés sont définis dans <code>config/sim.php</code>.</div></div>
    @endforelse
</div>

<div class="row g-3 mb-3">
    <div class="col-lg-6"><div class="sim-card sim-card-pad h-100">
        <h3 class="h6 fw-bold mb-1">Évolution des prix moyens</h3>
        <small class="text-muted d-block mb-2">Données validées — moyenne nationale mensuelle {{ $year }}</small>
        <div style="height:300px"><canvas id="lineChart"></canvas></div>
    </div></div>
    <div class="col-lg-6"><div class="sim-card sim-card-pad h-100">
        <h3 class="h6 fw-bold mb-1">Prix par catégorie</h3>
        <small class="text-muted d-block mb-2">Producteur · détail · gros (FCFA) — {{ $year }}</small>
        <div style="height:300px"><canvas id="barChart"></canvas></div>
    </div></div>
</div>

<div class="sim-card">
    <div class="sim-card-pad d-flex justify-content-between align-items-center">
        <div class="d-flex align-items-center gap-3"><span class="sim-kpi-ico" style="background:var(--sim-700)"><i class="fas fa-clipboard-list"></i></span><div><h3 class="h6 fw-bold mb-0">Dernières fiches</h3><small class="text-muted">{{ $ficheTotal }} fiche(s) au total</small></div></div>
        <a href="{{ route('admin.sim.fiches.index') }}" class="sim-btn light sm">Voir toutes <i class="fas fa-arrow-right"></i></a>
    </div>
    <div class="sim-scroll"><table class="sim-table">
        <thead><tr><th>Date</th><th>Marché</th><th>Enquêteur</th><th>Semaine</th><th>Statut</th><th></th></tr></thead>
        <tbody>
        @forelse($latest as $f)
            <tr>
                <td><b>{{ $f->collected_on->format('d/m/Y') }}</b></td>
                <td>{{ $f->market?->name ?? '—' }}</td>
                <td><span class="sim-avatar-sm me-1">{{ mb_strtoupper(mb_substr($f->collector?->name ?? '?', 0, 2)) }}</span>{{ $f->collector?->name ?? '—' }}</td>
                <td><span class="sim-week">{{ $f->week_label }}</span></td>
                <td><span class="sim-status {{ $f->status_class }}">{{ $f->status_label }}</span></td>
                <td class="text-end"><a class="sim-ico-btn" href="{{ route('admin.sim.fiches.show', $f) }}"><i class="fas fa-chevron-right"></i></a></td>
            </tr>
        @empty
            <tr><td colspan="6" class="text-center text-muted py-4">Aucune fiche pour le moment. Les relevés envoyés depuis l'application mobile apparaîtront ici.</td></tr>
        @endforelse
        </tbody>
    </table></div>
</div>
@endsection

@push('styles')
<style>
    .sim-kpi-ico { width: 44px; height: 44px; border-radius: 12px; color: #fff; display: grid; place-items: center; font-size: 1.05rem; flex-shrink: 0; }
    .sim-kpi-label { font-size: .64rem; letter-spacing: .08em; text-transform: uppercase; color: var(--sim-muted); font-weight: 800; }
    .sim-kpi-val { font-size: 1.5rem; font-weight: 800; color: var(--sim-900); line-height: 1.1; }
    .sim-kpi-val small { font-size: .75rem; color: var(--sim-muted); font-weight: 600; }
    .sim-price { border-radius: 16px; color: #fff; padding: 1rem 1.1rem; min-height: 118px; box-shadow: 0 6px 16px rgba(0,0,0,.12); }
    .sim-price .n { font-size: .74rem; font-weight: 800; letter-spacing: .06em; }
    .sim-price .v { font-size: 1.5rem; font-weight: 800; margin: .5rem 0 .3rem; }
    .sim-price .v small { font-size: .7rem; font-weight: 600; opacity: .9; }
    .sim-price .p { font-size: .66rem; opacity: .85; }
</style>
@endpush

@push('scripts')
<script>
    new Chart(document.getElementById('lineChart'), {
        type: 'line',
        data: @json($lineData),
        options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'top', labels: { usePointStyle: true, boxWidth: 8 } } }, scales: { y: { title: { display: true, text: 'Prix (FCFA)' } } } }
    });
    new Chart(document.getElementById('barChart'), {
        type: 'bar',
        data: @json($categoryData),
        options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom', labels: { usePointStyle: true, boxWidth: 8 } } }, scales: { y: { beginAtZero: true } } }
    });
</script>
@endpush
