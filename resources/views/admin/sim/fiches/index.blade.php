@extends('layouts.sim')

@section('title', 'SIM — Fiches de collecte')

@section('content')
@include('admin.sim.partials.flash')

<div class="sim-tabs">
    <a class="sim-tab active" href="{{ route('admin.sim.fiches.index') }}"><i class="fas fa-list"></i>Toutes les fiches</a>
    <a class="sim-tab" href="{{ route('admin.sim.fiches.releves', ['type' => 'collecte']) }}"><i class="fas fa-tag"></i>Fiche enquête collecte</a>
    <a class="sim-tab" href="{{ route('admin.sim.fiches.releves', ['type' => 'consommation']) }}"><i class="fas fa-tag"></i>Fiche enquête consommation</a>
    <a class="sim-tab" href="{{ route('admin.sim.fiches.create') }}"><i class="fas fa-plus"></i>Nouvelle fiche</a>
    <a class="sim-tab" href="{{ route('admin.sim.fiches.exports') }}"><i class="fas fa-file-export"></i>Export Excel / PDF</a>
</div>

<div class="sim-hero">
    <div class="grow">
        <div class="kicker"><i class="fas fa-mobile-screen me-1"></i>Arrivée mobile · CSAR</div>
        <h2>Fiches de collecte hebdomadaire</h2>
        <p>Liste des fiches envoyées depuis le mobile et saisies sur le web, avec filtres et pagination.</p>
    </div>
    <div class="sim-stats">
        <div class="sim-stat"><b>{{ $stats['total'] }}</b><span>Total</span></div>
        <div class="sim-stat"><b>{{ $stats['submitted'] }}</b><span>À valider</span></div>
        <div class="sim-stat"><b>{{ $stats['validated'] }}</b><span>Validées</span></div>
        <div class="sim-stat"><b>{{ $stats['draft'] }}</b><span>Brouillons</span></div>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-lg-8"><div class="sim-card sim-card-pad h-100">
        <h3 class="h6 fw-bold mb-1">Prix moyens par catégorie</h3>
        <small class="text-muted d-block mb-2">Producteur · détail · gros (FCFA) — tous relevés</small>
        <div style="height:240px"><canvas id="catChart"></canvas></div>
    </div></div>
    <div class="col-lg-4"><div class="sim-card sim-card-pad h-100">
        <h3 class="h6 fw-bold mb-1">Répartition par statut</h3>
        <small class="text-muted d-block mb-2">Toutes les fiches</small>
        <div style="height:240px"><canvas id="statusChart"></canvas></div>
    </div></div>
</div>

@php $statusTabs = ['' => 'Tous'] + collect(\App\Models\SimFiche::STATUSES)->map(fn ($s) => $s['label'])->all(); @endphp
<div class="sim-tabs mb-2">
    @foreach($statusTabs as $key => $label)
        <a class="sim-tab {{ ($status ?? '') === (string) $key ? 'active' : '' }}" href="{{ route('admin.sim.fiches.index', array_merge(request()->except('page', 'status'), $key !== '' ? ['status' => $key] : [])) }}">{{ $label }}<span class="n">{{ $key === '' ? $stats['total'] : ($counts[$key] ?? 0) }}</span></a>
    @endforeach
</div>

<div class="sim-card">
    <div class="sim-card-pad">
        <form method="GET" class="row g-2 align-items-end sim-filters">
            @if($status)<input type="hidden" name="status" value="{{ $status }}">@endif
            <div class="col-md-3"><label>Recherche</label><input class="form-control" name="search" value="{{ request('search') }}" placeholder="Marché, enquêteur…"></div>
            <div class="col-4 col-md-1"><label>Semaine</label><input class="form-control" type="number" min="1" max="53" name="week" value="{{ request('week') }}"></div>
            <div class="col-4 col-md-1"><label>Année</label><input class="form-control" type="number" name="year" value="{{ request('year') }}"></div>
            <div class="col-md-3"><label>Marché</label><select class="form-select" name="market_id"><option value="">Tous les marchés</option>@foreach($markets as $m)<option value="{{ $m->id }}" @selected(request('market_id') == $m->id)>{{ $m->name }}</option>@endforeach</select></div>
            <div class="col-4 col-md-1"><label>Par page</label><select class="form-select" name="per_page">@foreach([15, 30, 50, 100] as $n)<option @selected(request('per_page', 15) == $n)>{{ $n }}</option>@endforeach</select></div>
            <div class="col-md-3 d-flex gap-2"><button class="sim-btn"><i class="fas fa-filter"></i>Filtrer</button><a class="sim-btn light" href="{{ route('admin.sim.fiches.index') }}">Réinitialiser</a></div>
        </form>
    </div>
    <div class="sim-scroll"><table class="sim-table">
        <thead><tr><th>#</th><th>Date</th><th>Semaine</th><th>Type</th><th>Marché</th><th>Enquêteur</th><th class="num">Lignes</th><th>Statut</th><th class="text-end">Actions</th></tr></thead>
        <tbody>
        @forelse($fiches as $f)
            <tr>
                <td>{{ $f->id }}</td>
                <td>{{ $f->collected_on->format('d/m/Y') }}</td>
                <td><span class="sim-week">{{ $f->week_label }}</span></td>
                <td>{{ $f->survey_type === 'consommation' ? 'Consommation' : 'Collecte' }}</td>
                <td>{{ $f->market?->name ?? '—' }}</td>
                <td>{{ $f->collector?->name ?? ($f->creator?->name ?? '—') }}</td>
                <td class="num">{{ $f->releves_count }}</td>
                <td><span class="sim-status {{ $f->status_class }}">{{ $f->status_label }}</span></td>
                <td class="text-end text-nowrap">
                    <a class="sim-ico-btn" title="Voir" href="{{ route('admin.sim.fiches.show', $f) }}"><i class="fas fa-eye"></i></a>
                    @unless($f->isLocked())<a class="sim-ico-btn" title="Modifier" href="{{ route('admin.sim.fiches.edit', $f) }}"><i class="fas fa-pen"></i></a>@endunless
                    <a class="sim-ico-btn" title="Exporter (PDF)" href="{{ route('admin.sim.fiches.export', ['format' => 'pdf']) }}?year={{ $f->iso_year }}&week={{ $f->iso_week }}&market_id={{ $f->sim_market_id }}"><i class="fas fa-file-pdf"></i></a>
                </td>
            </tr>
        @empty
            <tr><td colspan="9" class="text-center text-muted py-5">Aucune fiche ne correspond à ces critères.</td></tr>
        @endforelse
        </tbody>
    </table></div>
    <div class="sim-card-pad d-flex justify-content-between align-items-center flex-wrap gap-2">
        <small class="text-muted">{{ $fiches->firstItem() ?? 0 }}–{{ $fiches->lastItem() ?? 0 }} sur {{ $fiches->total() }}</small>
        {{ $fiches->links('pagination::bootstrap-5') }}
    </div>
</div>
@endsection

@push('scripts')
<script>
    const cat = @json($byCategory);
    new Chart(document.getElementById('catChart'), { type: 'bar', data: { labels: cat.map(c => c.category), datasets: [
        { label: 'Producteur', data: cat.map(c => c.producteur ? Math.round(c.producteur) : null), backgroundColor: '#166534' },
        { label: 'Détail', data: cat.map(c => c.detail ? Math.round(c.detail) : null), backgroundColor: '#ca8a04' },
        { label: 'Gros', data: cat.map(c => c.gros ? Math.round(c.gros) : null), backgroundColor: '#2563eb' } ] },
        options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom', labels: { usePointStyle: true, boxWidth: 8 } } }, scales: { y: { beginAtZero: true } } } });
    new Chart(document.getElementById('statusChart'), { type: 'doughnut', data: { labels: ['Brouillon', 'À valider', 'Validée', 'Rejetée'],
        datasets: [{ data: [{{ $counts['draft'] ?? 0 }}, {{ $counts['submitted'] ?? 0 }}, {{ $counts['validated'] ?? 0 }}, {{ $counts['rejected'] ?? 0 }}], backgroundColor: ['#94a3b8', '#f59e0b', '#16a34a', '#dc2626'] }] },
        options: { responsive: true, maintainAspectRatio: false, cutout: '62%', plugins: { legend: { position: 'bottom', labels: { usePointStyle: true, boxWidth: 8 } } } } });
</script>
@endpush
