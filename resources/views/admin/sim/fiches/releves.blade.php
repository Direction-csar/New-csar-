@extends('layouts.sim')

@section('title', 'SIM — ' . $typeLabel)

@section('content')
@include('admin.sim.partials.flash')

<div class="sim-tabs">
    <a class="sim-tab" href="{{ route('admin.sim.fiches.index') }}"><i class="fas fa-list"></i>Toutes les fiches</a>
    <a class="sim-tab {{ $type === 'collecte' ? 'active' : '' }}" href="{{ route('admin.sim.fiches.releves', ['type' => 'collecte']) }}"><i class="fas fa-tag"></i>Fiche enquête collecte</a>
    <a class="sim-tab {{ $type === 'consommation' ? 'active' : '' }}" href="{{ route('admin.sim.fiches.releves', ['type' => 'consommation']) }}"><i class="fas fa-tag"></i>Fiche enquête consommation</a>
    <a class="sim-tab" href="{{ route('admin.sim.fiches.create') }}"><i class="fas fa-plus"></i>Nouvelle fiche</a>
    <a class="sim-tab" href="{{ route('admin.sim.fiches.exports') }}"><i class="fas fa-file-export"></i>Export Excel / PDF</a>
</div>

<div class="sim-hero">
    <div class="grow">
        <div class="kicker"><i class="fas fa-mobile-screen me-1"></i>Données mobile · {{ $typeLabel }}</div>
        <h2>{{ $typeLabel }}</h2>
        <p>Relevés de prix et quantités reçus du mobile pour cette catégorie CSAR.</p>
    </div>
    <div class="sim-stats">
        <div class="sim-stat"><b>{{ $stats['lines'] }}</b><span>Lignes</span></div>
        <div class="sim-stat"><b>{{ $stats['products'] }}</b><span>Produits</span></div>
        <div class="sim-stat"><b>{{ $stats['markets'] }}</b><span>Marchés</span></div>
    </div>
</div>

@php
    $tabs = ['' => 'Tous'] + collect(\App\Models\SimFiche::STATUSES)->map(fn ($s) => $s['label'])->all();
    $totalLines = (int) $counts->sum();
@endphp
<div class="sim-tabs mb-2">
    @foreach($tabs as $key => $label)
        <a class="sim-tab {{ request('status', '') === (string) $key ? 'active' : '' }}" href="{{ route('admin.sim.fiches.releves', array_merge(request()->except('page', 'status'), ['type' => $type], $key !== '' ? ['status' => $key] : [])) }}">{{ $label }}<span class="n">{{ $key === '' ? $totalLines : ($counts[$key] ?? 0) }}</span></a>
    @endforeach
</div>

<div class="sim-card">
    <div class="sim-card-pad">
        <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
            <div><h3 class="h6 fw-bold mb-0">Relevés — {{ $typeLabel }}</h3><small class="text-muted">{{ $rows->total() }} résultat(s) · page {{ $rows->currentPage() }}/{{ $rows->lastPage() }}</small></div>
            <div class="d-flex gap-2">
                <a class="sim-btn sm" href="{{ route('admin.sim.fiches.export', ['format' => 'xlsx', 'survey_type' => $type]) }}"><i class="fas fa-file-excel"></i>Excel</a>
                <a class="sim-btn sm light" href="{{ route('admin.sim.fiches.export', ['format' => 'pdf', 'survey_type' => $type]) }}"><i class="fas fa-file-pdf"></i>PDF</a>
                <a class="sim-btn sm gold" href="{{ route('admin.sim.fiches.create', ['type' => $type]) }}"><i class="fas fa-plus"></i>Nouvelle fiche</a>
            </div>
        </div>
        <form method="GET" class="row g-2 align-items-end sim-filters">
            <input type="hidden" name="type" value="{{ $type }}">
            @if(request('status'))<input type="hidden" name="status" value="{{ request('status') }}">@endif
            <div class="col-md-3"><label>Recherche</label><input class="form-control" name="search" value="{{ request('search') }}" placeholder="Produit…"></div>
            <div class="col-4 col-md-1"><label>Semaine</label><input class="form-control" type="number" min="1" max="53" name="week" value="{{ request('week') }}"></div>
            <div class="col-4 col-md-1"><label>Année</label><input class="form-control" type="number" name="year" value="{{ request('year') }}"></div>
            <div class="col-md-3"><label>Marché</label><select class="form-select" name="market_id"><option value="">Tous les marchés</option>@foreach($markets as $m)<option value="{{ $m->id }}" @selected(request('market_id') == $m->id)>{{ $m->name }}</option>@endforeach</select></div>
            <div class="col-4 col-md-1"><label>Par page</label><select class="form-select" name="per_page">@foreach([15, 30, 50, 100] as $n)<option @selected(request('per_page', 15) == $n)>{{ $n }}</option>@endforeach</select></div>
            <div class="col-md-3 d-flex gap-2"><button class="sim-btn"><i class="fas fa-filter"></i>Filtrer</button><a class="sim-btn light" href="{{ route('admin.sim.fiches.releves', ['type' => $type]) }}">Réinitialiser</a></div>
        </form>
    </div>
    <div class="sim-scroll"><table class="sim-table">
        <thead><tr><th>#</th><th>Date</th><th>Semaine</th><th>Marché</th><th>Enquêteur</th><th>Produit</th><th class="num">Qté</th><th class="num">Producteur</th><th class="num">Détail</th><th class="num">Demi-gros</th><th class="num">Gros</th><th>Statut</th><th></th></tr></thead>
        <tbody>
        @forelse($rows as $r)
            @php $st = \App\Models\SimFiche::STATUSES[$r->fiche_status] ?? null; @endphp
            <tr>
                <td>{{ $r->id }}</td>
                <td>{{ $r->collection_date->format('d/m/Y') }}</td>
                <td>@if($r->iso_week)<span class="sim-week">S{{ str_pad($r->iso_week, 2, '0', STR_PAD_LEFT) }}/{{ $r->iso_year }}</span>@endif</td>
                <td>{{ $r->market_name ?? '—' }}</td>
                <td>{{ $r->collector_name ?? '—' }}</td>
                <td><b>{{ $r->product_name ?? '—' }}</b> <small class="text-muted">({{ $r->product_unit ?: 'kg' }})</small></td>
                <td class="num">{{ $r->quantity_collected !== null ? number_format($r->quantity_collected, 2, ',', ' ') : '—' }}</td>
                <td class="num">{{ $r->price > 0 ? number_format($r->price, 2, ',', ' ') : '—' }}</td>
                <td class="num">{{ $r->retail_price !== null ? number_format($r->retail_price, 2, ',', ' ') : '—' }}</td>
                <td class="num">{{ $r->semi_wholesale_price !== null ? number_format($r->semi_wholesale_price, 2, ',', ' ') : '—' }}</td>
                <td class="num">{{ $r->wholesale_price !== null ? number_format($r->wholesale_price, 2, ',', ' ') : '—' }}</td>
                <td>@if($st)<span class="sim-status {{ $st['class'] }}">{{ $st['label'] }}</span>@endif</td>
                <td class="text-end">@if($r->fiche_id)<a class="sim-ico-btn" title="Voir la fiche" href="{{ route('admin.sim.fiches.show', $r->fiche_id) }}"><i class="fas fa-eye"></i></a>@endif</td>
            </tr>
        @empty
            <tr><td colspan="13" class="text-center text-muted py-5">Aucun relevé pour cette catégorie.</td></tr>
        @endforelse
        </tbody>
    </table></div>
    <div class="sim-card-pad d-flex justify-content-between align-items-center flex-wrap gap-2">
        <small class="text-muted">{{ $rows->firstItem() ?? 0 }}–{{ $rows->lastItem() ?? 0 }} sur {{ $rows->total() }}</small>
        {{ $rows->links('pagination::bootstrap-5') }}
    </div>
</div>
@endsection
