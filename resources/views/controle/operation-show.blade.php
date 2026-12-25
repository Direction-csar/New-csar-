@extends('layouts.stock-portal')

@section('title', $op->reference . ' - Circuit complet')
@section('page-title', 'Circuit de l\'opération ' . $op->reference)
@section('breadcrumb', 'CSAR › Gestion du contrôle › Instructions › ' . $op->reference)

@section('content')
<div class="row">
    <div class="col-lg-8">
        <div class="csar-card">
            <h5 class="mb-3">Détail de l'opération <span class="csar-badge csar-badge-{{ $op->status === 'verifiee' ? 'success' : ($op->status === 'rejetee' ? 'danger' : 'info') }} ms-2">{{ $op->status }}</span></h5>
            <div class="row g-3">
                <div class="col-md-4"><small class="text-muted d-block">Type</small><strong>{{ $op->type_label ?? $op->type }}</strong></div>
                <div class="col-md-4"><small class="text-muted d-block">Produit</small><strong>{{ $op->produit ?? '—' }}@if($op->format) [{{ rtrim(rtrim(number_format((float)$op->format,2,'.',''),'0'),'.') }}{{ $op->unite }}]@endif</strong></div>
                <div class="col-md-4"><small class="text-muted d-block">Magasin</small><strong>{{ $op->warehouse?->name ?? '—' }}</strong>@if($op->destinationWarehouse)<br><small>→ {{ $op->destinationWarehouse->name }}</small>@endif</div>
                <div class="col-md-4"><small class="text-muted d-block">Quantité demandée</small><strong>{{ number_format((float)($op->quantity_requested ?? 0), 1) }} contenants</strong>@if($op->quantity_requested_kg) <small>({{ number_format((float)$op->quantity_requested_kg, 1) }} kg)</small>@endif</div>
                <div class="col-md-4"><small class="text-muted d-block">Quantité exécutée</small><strong>{{ $op->quantity_executed !== null ? number_format((float)$op->quantity_executed, 1) . ' contenants' : '—' }}</strong>@if($op->quantity_executed_kg) <small>({{ number_format((float)$op->quantity_executed_kg, 1) }} kg)</small>@endif</div>
                <div class="col-md-4"><small class="text-muted d-block">Créée par</small><strong>{{ $op->creator?->name ?? '—' }}</strong><br><small class="text-muted">{{ $op->created_at?->format('d/m/Y H:i') }}</small></div>
            </div>
            @if($op->anomaly_report)
            <div class="alert alert-danger mt-3 mb-0"><i class="fas fa-exclamation-triangle"></i> <strong>Anomalie :</strong> {{ $op->anomaly_report }}</div>
            @endif
            @if($op->rejection_reason)
            <div class="alert alert-warning mt-3 mb-0"><i class="fas fa-times-circle"></i> <strong>Motif de rejet :</strong> {{ $op->rejection_reason }}</div>
            @endif
        </div>

        <div class="csar-card">
            <h5 class="mb-3">Circuit complet — traçabilité des acteurs</h5>
            <div class="table-responsive">
                <table class="table csar-table">
                    <thead><tr><th>Étape</th><th>Acteur</th><th>Date</th></tr></thead>
                    <tbody>
                        <tr><td><span class="csar-badge csar-badge-info">1. Création DG</span></td><td>{{ $op->creator?->name ?? '—' }}</td><td>{{ $op->created_at?->format('d/m/Y H:i') }}</td></tr>
                        <tr><td><span class="csar-badge csar-badge-info">2. Affectation DTL</span></td><td>{{ $op->inspector?->name ? 'Inspecteur : ' . $op->inspector->name : '—' }}</td><td>{{ $op->dtl_assigned_at?->format('d/m/Y H:i') ?? '—' }}</td></tr>
                        <tr><td><span class="csar-badge csar-badge-info">3. Transmission</span></td><td>{{ $op->magasinier?->name ? 'Magasinier : ' . $op->magasinier->name : '—' }}</td><td>{{ $op->inspector_transmitted_at?->format('d/m/Y H:i') ?? '—' }}</td></tr>
                        <tr><td><span class="csar-badge csar-badge-warning">4. Exécution</span></td><td>{{ $op->executor?->name ?? '—' }}</td><td>{{ $op->executed_at?->format('d/m/Y H:i') ?? '—' }}</td></tr>
                        <tr><td><span class="csar-badge csar-badge-success">5. Vérification</span></td><td>{{ $op->verifier?->name ?? '—' }}</td><td>{{ $op->verified_at?->format('d/m/Y H:i') ?? '—' }}</td></tr>
                    </tbody>
                </table>
            </div>
        </div>

        @if($op->movements && $op->movements->count())
        <div class="csar-card">
            <h5 class="mb-3">Mouvements rattachés (justificatifs)</h5>
            <div class="table-responsive">
                <table class="table csar-table">
                    <thead><tr><th>Référence</th><th>Magasin</th><th>Type</th><th>Quantité</th><th>Enregistré par</th><th>Statut</th></tr></thead>
                    <tbody>
                    @foreach($op->movements as $mv)
                    <tr>
                        <td class="small">{{ $mv->reference }}</td>
                        <td>{{ $mv->warehouse?->name ?? '—' }}</td>
                        <td>{{ $mv->type }}</td>
                        <td>{{ number_format((float)$mv->quantity, 1) }}</td>
                        <td>{{ $mv->creator?->name ?? '—' }}</td>
                        <td><span class="csar-badge csar-badge-{{ $mv->status === 'verifie' ? 'success' : ($mv->status === 'rejetee' ? 'danger' : 'warning') }}">{{ $mv->status }}</span></td>
                    </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        @endif
    </div>
    <div class="col-lg-4">
        <div class="csar-card">
            <h5 class="mb-3">Historique d'audit</h5>
            @forelse($audits as $audit)
            <div class="border-start border-2 ps-3 pb-3" style="border-color:#1D4ED8 !important">
                <div class="small fw-semibold">{{ $audit->description }}</div>
                <small class="text-muted">{{ $audit->created_at?->format('d/m/Y H:i:s') }}</small>
            </div>
            @empty
            <p class="text-muted small mb-0">Aucun événement d'audit enregistré.</p>
            @endforelse
        </div>
    </div>
</div>
@endsection
