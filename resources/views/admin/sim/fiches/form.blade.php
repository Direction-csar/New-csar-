@extends('layouts.sim')

@section('title', $fiche->exists ? 'SIM — Modifier la fiche #' . $fiche->id : 'SIM — Nouvelle fiche')

@section('content')
@include('admin.sim.partials.flash')

@php
    $lignes = old('lignes', $releves->map(fn ($r) => [
        'product_id' => $r->product_id, 'quantity' => $r->quantity_collected, 'producteur' => $r->price > 0 ? $r->price : null,
        'detail' => $r->retail_price, 'demi_gros' => $r->semi_wholesale_price, 'gros' => $r->wholesale_price, 'provenance' => $r->provenance,
    ])->values()->all());
    if (!$lignes) { $lignes = [[]]; }
    $surveyType = old('survey_type', request('type', $fiche->survey_type ?: 'collecte'));
@endphp

<form method="POST" action="{{ $fiche->exists ? route('admin.sim.fiches.update', $fiche) : route('admin.sim.fiches.store') }}">
    @csrf
    @if($fiche->exists) @method('PUT') @endif

    <div class="sim-card sim-card-pad mb-3">
        <h2 class="h5 fw-bold mb-3" style="color:var(--sim-900)">{{ $fiche->exists ? 'Modifier la fiche #' . $fiche->id : 'Nouvelle fiche de collecte' }}</h2>
        <div class="row g-3 sim-filters">
            <div class="col-md-3"><label>Type d'enquête</label>
                <select name="survey_type" class="form-select">@foreach(\App\Models\SimFiche::SURVEY_TYPES as $k => $label)<option value="{{ $k }}" @selected($surveyType === $k)>{{ $label }}</option>@endforeach</select></div>
            <div class="col-md-3"><label>Marché</label>
                <select name="sim_market_id" class="form-select" required><option value="">Choisir…</option>@foreach($markets as $m)<option value="{{ $m->id }}" @selected(old('sim_market_id', $fiche->sim_market_id) == $m->id)>{{ $m->name }}</option>@endforeach</select></div>
            <div class="col-md-3"><label>Enquêteur</label>
                <select name="collector_id" class="form-select" required><option value="">Choisir…</option>@foreach($collectors as $c)<option value="{{ $c->id }}" @selected(old('collector_id', $fiche->collector_id) == $c->id)>{{ $c->name }}</option>@endforeach</select></div>
            <div class="col-md-3"><label>Date de collecte</label>
                <input type="date" name="collected_on" class="form-control" max="{{ now()->toDateString() }}" value="{{ old('collected_on', optional($fiche->collected_on)->toDateString()) }}" required></div>
            <div class="col-12"><label>Observations</label><textarea name="observations" rows="2" class="form-control">{{ old('observations', $fiche->observations) }}</textarea></div>
        </div>
    </div>

    <div class="sim-card mb-3">
        <div class="sim-card-pad d-flex justify-content-between align-items-center">
            <div><h3 class="h6 fw-bold mb-0">Relevés de prix</h3><small class="text-muted">Un produit par ligne — prix en FCFA par unité.</small></div>
            <button type="button" class="sim-btn gold sm" id="addLine"><i class="fas fa-plus"></i>Ajouter un produit</button>
        </div>
        <div class="sim-scroll"><table class="sim-table" id="lines">
            <thead><tr><th style="min-width:210px">Produit</th><th>Provenance</th><th class="num">Quantité</th><th class="num">Producteur</th><th class="num">Détail</th><th class="num">Demi-gros</th><th class="num">Gros</th><th></th></tr></thead>
            <tbody>
            @foreach($lignes as $i => $l)
                <tr>
                    <td><select name="lignes[{{ $i }}][product_id]" class="form-select form-select-sm" required><option value="">Choisir…</option>@foreach($products as $p)<option value="{{ $p->id }}" @selected(($l['product_id'] ?? null) == $p->id)>{{ $p->name }} ({{ $p->unit }})</option>@endforeach</select></td>
                    <td><input name="lignes[{{ $i }}][provenance]" class="form-control form-control-sm" value="{{ $l['provenance'] ?? '' }}"></td>
                    @foreach(['quantity', 'producteur', 'detail', 'demi_gros', 'gros'] as $f)
                        <td><input type="number" step="0.01" min="0" name="lignes[{{ $i }}][{{ $f }}]" class="form-control form-control-sm text-end" value="{{ $l[$f] ?? '' }}" style="min-width:92px"></td>
                    @endforeach
                    <td><button type="button" class="sim-ico-btn del rm" title="Retirer"><i class="fas fa-xmark"></i></button></td>
                </tr>
            @endforeach
            </tbody>
        </table></div>
    </div>

    <div class="d-flex gap-2 flex-wrap">
        <button class="sim-btn light" name="action" value="draft"><i class="fas fa-floppy-disk"></i>Enregistrer{{ $fiche->exists ? '' : ' en brouillon' }}</button>
        <button class="sim-btn" name="action" value="submit"><i class="fas fa-paper-plane"></i>Enregistrer et soumettre à validation</button>
        <a class="sim-btn light" href="{{ $fiche->exists ? route('admin.sim.fiches.show', $fiche) : route('admin.sim.fiches.index') }}">Annuler</a>
    </div>
</form>
@endsection

@push('scripts')
<script>
    const body = document.querySelector('#lines tbody');
    document.getElementById('addLine').addEventListener('click', () => {
        const rows = body.querySelectorAll('tr');
        const clone = rows[rows.length - 1].cloneNode(true);
        const idx = rows.length;
        clone.querySelectorAll('select, input').forEach(el => {
            el.name = el.name.replace(/lignes\[\d+\]/, `lignes[${idx}]`);
            el.value = '';
        });
        body.appendChild(clone);
    });
    body.addEventListener('click', e => {
        const btn = e.target.closest('.rm'); if (!btn) return;
        if (body.querySelectorAll('tr').length > 1) btn.closest('tr').remove();
    });
</script>
@endpush
