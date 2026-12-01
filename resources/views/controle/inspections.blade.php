@extends('layouts.stock-portal')

@section('title', 'Suivi des inspections - Gestion du contrôle')
@section('page-title', 'Suivi des inspections')
@section('breadcrumb', 'CSAR › Gestion du contrôle › Inspections')

@section('content')
<div class="csar-card">
    <h5 class="mb-1">Charge et résultats par inspecteur</h5>
    <small class="text-muted d-block mb-3">Vision nationale de l'activité de contrôle terrain.</small>

    <div class="table-responsive">
        <table class="table csar-table align-middle">
            <thead>
                <tr>
                    <th>Inspecteur</th><th>Statut</th><th>Magasins affectés</th><th>Missions totales</th>
                    <th>En cours</th><th>Vérifiées</th><th>Rejetées</th><th>Anomalies</th>
                </tr>
            </thead>
            <tbody>
            @forelse($inspecteurs as $insp)
            <tr>
                <td class="fw-semibold">{{ $insp['name'] }}</td>
                <td><span class="csar-badge csar-badge-{{ $insp['is_active'] ? 'success' : 'muted' }}">{{ $insp['is_active'] ? 'Actif' : 'Inactif' }}</span></td>
                <td><span class="badge bg-light text-dark border">{{ $insp['magasins'] }}</span></td>
                <td>{{ $insp['missions_total'] }}</td>
                <td>@if($insp['en_cours'] > 0)<span class="csar-badge csar-badge-info">{{ $insp['en_cours'] }}</span>@else 0 @endif</td>
                <td>@if($insp['verifiees'] > 0)<span class="csar-badge csar-badge-success">{{ $insp['verifiees'] }}</span>@else 0 @endif</td>
                <td>@if($insp['rejetees'] > 0)<span class="csar-badge csar-badge-danger">{{ $insp['rejetees'] }}</span>@else 0 @endif</td>
                <td>@if($insp['anomalies'] > 0)<span class="csar-badge csar-badge-warning">{{ $insp['anomalies'] }}</span>@else 0 @endif</td>
            </tr>
            @empty
            <tr><td colspan="8" class="csar-table-empty"><i class="fas fa-user-shield"></i>Aucun inspecteur enregistré</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
