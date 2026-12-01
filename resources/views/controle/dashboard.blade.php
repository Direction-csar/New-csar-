@extends('layouts.stock-portal')

@section('title', 'Tableau de bord national - Gestion du contrôle')
@section('page-title', 'Tableau de bord national')
@section('breadcrumb', 'CSAR › Gestion du contrôle › Tableau de bord')

@section('content')
<div class="alert-strip alert-info mb-3" style="border-left:4px solid #1D4ED8">
    <i class="fas fa-eye"></i>
    <div>Module de <strong>centralisation nationale</strong> — consultation et reporting. Les validations et exécutions opérationnelles restent réservées aux inspecteurs, magasiniers, DTL et DG.</div>
</div>

<div class="kpi-grid">
    <div class="kpi"><div class="ic ic-blue"><i class="fas fa-file-signature"></i></div><div><div class="v">{{ number_format($stats['instructions_envoyees']) }}</div><div class="l">Instructions envoyées</div></div></div>
    <div class="kpi"><div class="ic ic-green"><i class="fas fa-clipboard-check"></i></div><div><div class="v">{{ number_format($stats['inspections_realisees']) }}</div><div class="l">Inspections réalisées</div></div></div>
    <div class="kpi"><div class="ic ic-amber"><i class="fas fa-hourglass-half"></i></div><div><div class="v">{{ number_format($stats['inspections_en_attente']) }}</div><div class="l">Inspections en attente</div></div></div>
    <div class="kpi"><div class="ic ic-night"><i class="fas fa-dolly"></i></div><div><div class="v">{{ number_format($stats['operations_executees']) }}</div><div class="l">Opérations exécutées</div></div></div>
    <div class="kpi"><div class="ic ic-orange"><i class="fas fa-search"></i></div><div><div class="v">{{ number_format($stats['operations_en_controle']) }}</div><div class="l">En attente de contrôle</div></div></div>
    <div class="kpi"><div class="ic ic-green"><i class="fas fa-check-double"></i></div><div><div class="v">{{ number_format($stats['operations_validees']) }}</div><div class="l">Opérations validées</div></div></div>
    <div class="kpi"><div class="ic ic-red"><i class="fas fa-times-circle"></i></div><div><div class="v">{{ number_format($stats['operations_rejetees']) }}</div><div class="l">Opérations rejetées</div></div></div>
    <div class="kpi"><div class="ic ic-red"><i class="fas fa-exclamation-triangle"></i></div><div><div class="v">{{ number_format($stats['anomalies']) }}</div><div class="l">Anomalies détectées</div></div></div>
</div>

<div class="kpi-grid">
    <div class="kpi"><div class="ic ic-blue"><i class="fas fa-arrow-circle-down"></i></div><div><div class="v">{{ number_format($stats['entrees']) }}</div><div class="l">Entrées vérifiées</div></div></div>
    <div class="kpi"><div class="ic ic-orange"><i class="fas fa-arrow-circle-up"></i></div><div><div class="v">{{ number_format($stats['sorties']) }}</div><div class="l">Sorties vérifiées</div></div></div>
    <div class="kpi"><div class="ic ic-night"><i class="fas fa-exchange-alt"></i></div><div><div class="v">{{ number_format($stats['transferts']) }}</div><div class="l">Transferts</div></div></div>
    <div class="kpi"><div class="ic ic-amber"><i class="fas fa-clipboard-list"></i></div><div><div class="v">{{ number_format($stats['inventaires']) }}</div><div class="l">Inventaires &amp; ajustements</div></div></div>
    <div class="kpi"><div class="ic ic-blue"><i class="fas fa-warehouse"></i></div><div><div class="v">{{ number_format($warehousesCount) }}</div><div class="l">Magasins actifs</div></div></div>
    <div class="kpi"><div class="ic ic-green"><i class="fas fa-map-marked-alt"></i></div><div><div class="v">{{ number_format($regionsCount) }}</div><div class="l">Régions couvertes</div></div></div>
    <div class="kpi"><div class="ic ic-night"><i class="fas fa-user-shield"></i></div><div><div class="v">{{ number_format($inspecteursActifs) }}</div><div class="l">Inspecteurs actifs</div></div></div>
    <div class="kpi"><div class="ic ic-blue"><i class="fas fa-users"></i></div><div><div class="v">{{ number_format($magasiniersActifs) }}</div><div class="l">Magasiniers actifs</div></div></div>
</div>

<div class="row">
    <div class="col-lg-7">
        <div class="card">
            <div class="card-h"><h3><i class="fas fa-stream"></i> Dernières instructions</h3>
                <a href="{{ route('controle.operations.index') }}" class="btn btn-sm btn-outline-primary">Tout voir</a>
            </div>
            <div class="table-responsive">
                <table class="table csar-table">
                    <thead><tr><th>Référence</th><th>Type</th><th>Magasin</th><th>Inspecteur</th><th>Statut</th></tr></thead>
                    <tbody>
                    @forelse($dernieresOperations as $op)
                    <tr>
                        <td><a href="{{ route('controle.operations.show', $op->id) }}" class="fw-semibold">{{ $op->reference }}</a></td>
                        <td>{{ $op->type_label ?? $op->type }}</td>
                        <td>{{ $op->warehouse?->name ?? '—' }}</td>
                        <td>{{ $op->inspector?->name ?? '—' }}</td>
                        <td><span class="csar-badge csar-badge-{{ $op->status === 'verifiee' ? 'success' : ($op->status === 'rejetee' ? 'danger' : ($op->status === 'anomalie' ? 'warning' : 'info')) }}">{{ $op->status }}</span></td>
                    </tr>
                    @empty
                    <tr><td colspan="5" class="csar-table-empty"><i class="fas fa-inbox"></i>Aucune instruction enregistrée</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="card">
            <div class="card-h"><h3><i class="fas fa-exclamation-triangle"></i> Anomalies récentes</h3>
                <a href="{{ route('controle.anomalies.index') }}" class="btn btn-sm btn-outline-danger">Tout voir</a>
            </div>
            <div class="table-responsive">
                <table class="table csar-table">
                    <thead><tr><th>Opération</th><th>Magasin</th><th>Anomalie</th></tr></thead>
                    <tbody>
                    @forelse($anomaliesRecentes as $op)
                    <tr>
                        <td><a href="{{ route('controle.operations.show', $op->id) }}">{{ $op->reference }}</a></td>
                        <td>{{ $op->warehouse?->name ?? '—' }}</td>
                        <td class="small text-muted">{{ \Illuminate\Support\Str::limit($op->anomaly_report, 60) }}</td>
                    </tr>
                    @empty
                    <tr><td colspan="3" class="csar-table-empty"><i class="fas fa-check-circle"></i>Aucune anomalie signalée</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        <div class="card">
            <div class="card-h"><h3><i class="fas fa-dolly"></i> Derniers mouvements</h3>
                <a href="{{ route('controle.mouvements.index') }}" class="btn btn-sm btn-outline-primary">Tout voir</a>
            </div>
            <div class="table-responsive">
                <table class="table csar-table">
                    <thead><tr><th>Référence</th><th>Magasin</th><th>Statut</th></tr></thead>
                    <tbody>
                    @forelse($derniersMouvements->take(5) as $mv)
                    <tr>
                        <td class="small">{{ $mv->reference }}</td>
                        <td>{{ $mv->warehouse?->name ?? '—' }}</td>
                        <td><span class="csar-badge csar-badge-{{ $mv->status === 'verifie' ? 'success' : ($mv->status === 'rejetee' ? 'danger' : 'warning') }}">{{ $mv->status }}</span></td>
                    </tr>
                    @empty
                    <tr><td colspan="3" class="csar-table-empty"><i class="fas fa-inbox"></i>Aucun mouvement</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
