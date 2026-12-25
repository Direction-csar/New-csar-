@extends('layouts.stock-portal')

@section('title', 'Suivi des mouvements - Gestion du contrôle')
@section('page-title', 'Mouvements de stock')
@section('breadcrumb', 'CSAR › Gestion du contrôle › Mouvements')

@section('content')
<div class="csar-card">
    <form method="GET" class="row g-2 mb-3 align-items-end">
        <div class="col-md-2"><label class="form-label small">Type</label>
            <select name="mtype" class="form-select form-select-sm">
                <option value="">Tous</option>
                <option value="entree" @selected(($filters['mtype'] ?? '') === 'entree')>Entrées</option>
                <option value="sortie" @selected(($filters['mtype'] ?? '') === 'sortie')>Sorties</option>
                <option value="transfert" @selected(($filters['mtype'] ?? '') === 'transfert')>Transferts</option>
                <option value="ajustement" @selected(($filters['mtype'] ?? '') === 'ajustement')>Inventaires/ajustements</option>
            </select>
        </div>
        <div class="col-md-2"><label class="form-label small">Statut</label>
            <select name="status" class="form-select form-select-sm">
                <option value="">Tous</option>
                <option value="en_attente" @selected(($filters['status'] ?? '') === 'en_attente')>En attente</option>
                <option value="verifie" @selected(($filters['status'] ?? '') === 'verifie')>Vérifié</option>
                <option value="rejetee" @selected(($filters['status'] ?? '') === 'rejetee')>Rejeté</option>
                <option value="anomalie" @selected(($filters['status'] ?? '') === 'anomalie')>Anomalie</option>
            </select>
        </div>
        <div class="col-md-2"><label class="form-label small">Région</label>
            <select name="region" class="form-select form-select-sm">
                <option value="">Toutes</option>
                @foreach($regions as $r)
                <option value="{{ $r }}" @selected(($filters['region'] ?? '') === $r)>{{ $r }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2"><label class="form-label small">Magasin</label>
            <select name="warehouse_id" class="form-select form-select-sm">
                <option value="">Tous</option>
                @foreach($warehouses as $wh)
                <option value="{{ $wh->id }}" @selected(($filters['warehouse_id'] ?? '') == $wh->id)>{{ $wh->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2"><label class="form-label small">Magasinier</label>
            <select name="magasinier_id" class="form-select form-select-sm">
                <option value="">Tous</option>
                @foreach($magasiniers as $mag)
                <option value="{{ $mag->id }}" @selected(($filters['magasinier_id'] ?? '') == $mag->id)>{{ $mag->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3">
            <button type="submit" class="btn btn-sm btn-primary"><i class="fas fa-filter"></i> Filtrer</button>
            <a href="{{ route('controle.mouvements.index') }}" class="btn btn-sm btn-outline-secondary">Réinitialiser</a>
        </div>
    </form>

    <div class="table-responsive">
        <table class="table csar-table align-middle">
            <thead>
                <tr><th>Référence</th><th>Date</th><th>Magasin</th><th>Région</th><th>Libellé</th><th>Quantité</th><th>Enregistré par</th><th>Statut</th></tr>
            </thead>
            <tbody>
            @forelse($mouvements as $mv)
            @php $meta = json_decode($mv->metadata ?? '{}', true) ?: []; @endphp
            <tr>
                <td class="small fw-semibold">{{ $mv->reference }}@if($mv->numero_transfert)<br><small class="text-muted">{{ $mv->numero_transfert }}</small>@endif</td>
                <td class="small">{{ $mv->created_at?->format('d/m/Y H:i') }}</td>
                <td>{{ $mv->warehouse?->name ?? '—' }}</td>
                <td>{{ $mv->warehouse?->region ?? '—' }}</td>
                <td class="small">{{ \Illuminate\Support\Str::limit($mv->reason, 45) }}</td>
                <td>{{ number_format((float)$mv->quantity, 1) }}@if(!empty($meta['entry_kg']) || !empty($meta['exit_kg'])) <small class="text-muted">({{ number_format((float)($meta['entry_kg'] ?: $meta['exit_kg']), 1) }} kg)</small>@endif</td>
                <td>{{ $mv->creator?->name ?? '—' }}</td>
                <td><span class="csar-badge csar-badge-{{ $mv->status === 'verifie' ? 'success' : ($mv->status === 'rejetee' ? 'danger' : ($mv->status === 'anomalie' ? 'warning' : 'muted')) }}">{{ $mv->status ?? '—' }}</span></td>
            </tr>
            @empty
            <tr><td colspan="8" class="csar-table-empty"><i class="fas fa-search"></i>Aucun mouvement ne correspond aux filtres</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-3">{{ $mouvements->links() }}</div>
</div>
@endsection
