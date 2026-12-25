@extends('layouts.sim')

@section('title', 'SIM — Export Excel / PDF')

@section('content')
@include('admin.sim.partials.flash')

<div class="sim-hero">
    <div class="grow">
        <div class="kicker"><i class="fas fa-file-export me-1"></i>Exports</div>
        <h2>Export Excel / PDF</h2>
        <p>Exportez les relevés de prix (jusqu'à 5 000 lignes) selon les filtres choisis. Laissez vide pour tout exporter.</p>
    </div>
    <div class="sim-stats"><div class="sim-stat"><b>{{ $total }}</b><span>Relevés</span></div></div>
</div>

<div class="sim-card sim-card-pad">
    <form method="GET" id="exportForm" class="row g-3 sim-filters">
        <div class="col-md-3"><label>Type d'enquête</label>
            <select name="survey_type" class="form-select"><option value="">Tous</option>@foreach(\App\Models\SimFiche::SURVEY_TYPES as $k => $label)<option value="{{ $k }}">{{ $label }}</option>@endforeach</select></div>
        <div class="col-md-3"><label>Statut de la fiche</label>
            <select name="status" class="form-select"><option value="">Tous</option>@foreach(\App\Models\SimFiche::STATUSES as $k => $s)<option value="{{ $k }}">{{ $s['label'] }}</option>@endforeach</select></div>
        <div class="col-md-6"><label>Marché</label>
            <select name="market_id" class="form-select"><option value="">Tous les marchés</option>@foreach($markets as $m)<option value="{{ $m->id }}">{{ $m->name }}</option>@endforeach</select></div>
        <div class="col-md-3"><label>Année</label><input type="number" name="year" class="form-control" placeholder="{{ now()->year }}"></div>
        <div class="col-md-3"><label>Semaine</label><input type="number" min="1" max="53" name="week" class="form-control"></div>
        <div class="col-12 d-flex gap-2 pt-2">
            <button type="submit" formaction="{{ route('admin.sim.fiches.export', ['format' => 'xlsx']) }}" class="sim-btn"><i class="fas fa-file-excel"></i>Télécharger en Excel</button>
            <button type="submit" formaction="{{ route('admin.sim.fiches.export', ['format' => 'pdf']) }}" class="sim-btn light"><i class="fas fa-file-pdf"></i>Télécharger en PDF</button>
        </div>
    </form>
</div>
@endsection
