@extends('layouts.stock-portal')

@section('title', 'Magasins affectés - Portail Inspecteur')
@section('page-title', 'Magasins affectés')
@section('breadcrumb', 'CSAR › Portail Inspecteur › Magasins affectés')

@section('content')
<div class="csar-card">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h5 class="mb-1">Périmètre de contrôle</h5>
            <small class="text-muted">Magasins officiellement affectés à votre inspection. Vous ne pouvez contrôler que ces magasins.</small>
        </div>
        <span class="badge bg-primary" style="font-size:.85rem">{{ $warehouses->count() }} magasin(s)</span>
    </div>

    @if($warehouses->isEmpty())
    <div class="text-center py-5 text-muted">
        <i class="fas fa-warehouse fa-3x mb-3" style="opacity:.3"></i>
        <p class="mb-0 fw-semibold">Aucun magasin affecté</p>
        <small>Contactez la DTL pour obtenir vos affectations de contrôle.</small>
    </div>
    @else
    <div class="table-responsive">
        <table class="table csar-table align-middle">
            <thead>
                <tr>
                    <th>Magasin</th>
                    <th>Région</th>
                    <th>Ville</th>
                    <th>Stock officiel</th>
                    <th>Magasinier(s)</th>
                    <th>Statut</th>
                </tr>
            </thead>
            <tbody>
                @foreach($warehouses as $wh)
                @php $balance = $stocks[$wh->id] ?? ['sacs' => 0, 'kg' => 0]; @endphp
                <tr>
                    <td class="fw-semibold">{{ $wh->name }}</td>
                    <td>{{ $wh->region ?? '—' }}</td>
                    <td>{{ $wh->city ?? '—' }}</td>
                    <td>
                        <span class="badge bg-light text-dark border">{{ number_format($balance['sacs'] ?? 0, 0, ',', ' ') }} contenants</span>
                        @if(($balance['kg'] ?? 0) > 0)
                        <small class="text-muted">({{ number_format($balance['kg'], 0, ',', ' ') }} kg)</small>
                        @endif
                    </td>
                    <td>
                        @forelse(($magasiniers[$wh->id] ?? collect()) as $mag)
                        <span class="badge {{ $mag->is_active ? 'bg-success' : 'bg-secondary' }} mb-1">{{ $mag->name }}</span>
                        @empty
                        <span class="text-muted small">Aucun magasinier</span>
                        @endforelse
                    </td>
                    <td>
                        @if($wh->status === 'active')
                        <span class="badge bg-success">Actif</span>
                        @else
                        <span class="badge bg-secondary">{{ $wh->status }}</span>
                        @endif
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @endif
</div>
@endsection
