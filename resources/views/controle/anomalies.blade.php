@extends('layouts.stock-portal')

@section('title', 'Anomalies - Gestion du contrôle')
@section('page-title', 'Anomalies détectées')
@section('breadcrumb', 'CSAR › Gestion du contrôle › Anomalies')

@section('content')
<div class="csar-card">
    <h5 class="mb-3">Anomalies signalées sur les opérations — vision nationale</h5>
    <div class="table-responsive">
        <table class="table csar-table align-middle">
            <thead>
                <tr><th>Opération</th><th>Magasin</th><th>Inspecteur</th><th>Magasinier</th><th>Anomalie déclarée</th><th>Statut</th><th></th></tr>
            </thead>
            <tbody>
            @forelse($operations as $op)
            <tr>
                <td class="small fw-semibold">{{ $op->reference }}</td>
                <td>{{ $op->warehouse?->name ?? '—' }}<br><small class="text-muted">{{ $op->warehouse?->region }}</small></td>
                <td>{{ $op->inspector?->name ?? '—' }}</td>
                <td>{{ $op->magasinier?->name ?? '—' }}</td>
                <td class="small">{{ \Illuminate\Support\Str::limit($op->anomaly_report, 80) }}</td>
                <td><span class="csar-badge csar-badge-{{ $op->status === 'verifiee' ? 'success' : ($op->status === 'rejetee' ? 'danger' : 'warning') }}">{{ $op->status }}</span></td>
                <td class="actions"><a href="{{ route('controle.operations.show', $op->id) }}" class="btn btn-sm btn-outline-primary py-0 px-2" style="font-size:.75rem">Circuit</a></td>
            </tr>
            @empty
            <tr><td colspan="7" class="csar-table-empty"><i class="fas fa-check-circle"></i>Aucune anomalie signalée — le circuit est sain</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-3">{{ $operations->links() }}</div>
</div>
@endsection
