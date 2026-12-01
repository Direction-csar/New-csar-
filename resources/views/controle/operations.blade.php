@extends('layouts.stock-portal')

@section('title', 'Suivi des instructions - Gestion du contrôle')
@section('page-title', 'Suivi des instructions')
@section('breadcrumb', 'CSAR › Gestion du contrôle › Instructions')

@section('content')
<div class="csar-card">
    <form method="GET" class="row g-2 mb-3 align-items-end">
        <div class="col-md-2"><label class="form-label small">Statut</label>
            <select name="status" class="form-select form-select-sm">
                <option value="">Tous</option>
                @foreach($statuses as $st)
                <option value="{{ $st }}" @selected(($filters['status'] ?? '') === $st)>{{ $st }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2"><label class="form-label small">Type</label>
            <select name="type" class="form-select form-select-sm">
                <option value="">Tous</option>
                <option value="entry" @selected(($filters['type'] ?? '') === 'entry')>Entrée</option>
                <option value="exit" @selected(($filters['type'] ?? '') === 'exit')>Sortie</option>
                <option value="transfer" @selected(($filters['type'] ?? '') === 'transfer')>Transfert</option>
                <option value="inventory" @selected(($filters['type'] ?? '') === 'inventory')>Inventaire</option>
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
        <div class="col-md-2"><label class="form-label small">Inspecteur</label>
            <select name="inspector_id" class="form-select form-select-sm">
                <option value="">Tous</option>
                @foreach($inspecteurs as $insp)
                <option value="{{ $insp->id }}" @selected(($filters['inspector_id'] ?? '') == $insp->id)>{{ $insp->name }}</option>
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
        <div class="col-md-2"><label class="form-label small">Du</label>
            <input type="date" name="from" class="form-control form-control-sm" value="{{ $filters['from'] ?? '' }}">
        </div>
        <div class="col-md-2"><label class="form-label small">Au</label>
            <input type="date" name="to" class="form-control form-control-sm" value="{{ $filters['to'] ?? '' }}">
        </div>
        <div class="col-md-4">
            <button type="submit" class="btn btn-sm btn-primary"><i class="fas fa-filter"></i> Filtrer</button>
            <a href="{{ route('controle.operations.index') }}" class="btn btn-sm btn-outline-secondary">Réinitialiser</a>
        </div>
    </form>

    <div class="table-responsive">
        <table class="table csar-table align-middle">
            <thead>
                <tr>
                    <th>Référence</th><th>Type</th><th>Produit</th><th>Magasin</th><th>Région</th>
                    <th>Inspecteur</th><th>Magasinier</th><th>Qté demandée</th><th>Qté exécutée</th><th>Statut</th><th></th>
                </tr>
            </thead>
            <tbody>
            @forelse($operations as $op)
            <tr>
                <td class="fw-semibold small">{{ $op->reference }}</td>
                <td>{{ $op->type_label ?? $op->type }}</td>
                <td>{{ $op->produit ?? '—' }}@if($op->format) <small class="text-muted">[{{ rtrim(rtrim(number_format((float)$op->format,2,'.',''),'0'),'.') }}{{ $op->unite }}]</small>@endif</td>
                <td>{{ $op->warehouse?->name ?? '—' }}@if($op->destinationWarehouse)<br><small class="text-muted">→ {{ $op->destinationWarehouse->name }}</small>@endif</td>
                <td>{{ $op->warehouse?->region ?? '—' }}</td>
                <td>{{ $op->inspector?->name ?? '—' }}</td>
                <td>{{ $op->magasinier?->name ?? '—' }}</td>
                <td>{{ number_format((float)($op->quantity_requested ?? 0), 1) }}</td>
                <td>{{ $op->quantity_executed !== null ? number_format((float)$op->quantity_executed, 1) : '—' }}</td>
                <td><span class="csar-badge csar-badge-{{ $op->status === 'verifiee' ? 'success' : ($op->status === 'rejetee' ? 'danger' : ($op->status === 'anomalie' ? 'warning' : 'info')) }}">{{ $op->status }}</span></td>
                <td class="actions"><a href="{{ route('controle.operations.show', $op->id) }}" class="btn btn-sm btn-outline-primary py-0 px-2" style="font-size:.75rem">Circuit</a></td>
            </tr>
            @empty
            <tr><td colspan="11" class="csar-table-empty"><i class="fas fa-search"></i>Aucune instruction ne correspond aux filtres</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-3">{{ $operations->links() }}</div>
</div>
@endsection
