@extends('layouts.dg-modern')

@section('title', 'Gestion du courrier — DG')

@section('content')
<div class="container-fluid py-3">

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show">{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <h4 class="mb-3"><i class="fas fa-envelope-open-text me-2"></i>Gestion du courrier</h4>

    {{-- Indicateurs du tableau de bord DG --}}
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3 col-xl-2">
            <div class="card border-0 shadow-sm text-center p-3 h-100">
                <div class="fs-3 fw-bold">{{ $stats['total'] }}</div>
                <div class="text-muted small">Total reçus</div>
            </div>
        </div>
        <div class="col-6 col-md-3 col-xl-2">
            <div class="card border-0 shadow-sm text-center p-3 h-100 border-start border-primary border-3">
                <div class="fs-3 fw-bold text-primary">{{ $stats['en_attente_lecture'] }}</div>
                <div class="text-muted small">En attente de lecture DG</div>
            </div>
        </div>
        <div class="col-6 col-md-3 col-xl-2">
            <div class="card border-0 shadow-sm text-center p-3 h-100">
                <div class="fs-3 fw-bold text-info">{{ $stats['en_circulation'] }}</div>
                <div class="text-muted small">À traiter / en circulation</div>
            </div>
        </div>
        <div class="col-6 col-md-3 col-xl-2">
            <div class="card border-0 shadow-sm text-center p-3 h-100">
                <div class="fs-3 fw-bold text-warning">{{ $stats['urgents'] }}</div>
                <div class="text-muted small">Urgents</div>
            </div>
        </div>
        <div class="col-6 col-md-3 col-xl-2">
            <div class="card border-0 shadow-sm text-center p-3 h-100 border-start border-danger border-3">
                <div class="fs-3 fw-bold text-danger">{{ $stats['en_retard'] }}</div>
                <div class="text-muted small">En retard</div>
            </div>
        </div>
        <div class="col-6 col-md-3 col-xl-2">
            <div class="card border-0 shadow-sm text-center p-3 h-100">
                <div class="fs-3 fw-bold text-success">{{ $stats['traites'] }}</div>
                <div class="text-muted small">Traités</div>
            </div>
        </div>
    </div>

    {{-- Courriers à présenter au DG --}}
    @if($aLire->isNotEmpty())
        <div class="card border-0 shadow-sm mb-4 border-start border-primary border-3">
            <div class="card-header bg-white">
                <h6 class="mb-0 text-primary"><i class="fas fa-inbox me-1"></i> Courriers en attente de votre lecture</h6>
            </div>
            <div class="list-group list-group-flush">
                @foreach($aLire as $courrier)
                    <a href="{{ route('dg.courrier.show', $courrier->id) }}" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">
                        <div>
                            <strong>{{ $courrier->numero_reference }}</strong>
                            @if($courrier->priorite === 'urgente') <span class="badge bg-danger ms-1">URGENT</span> @endif
                            <div class="small text-muted">{{ $courrier->origine }} — {{ Str::limit($courrier->objet, 90) }}</div>
                        </div>
                        <span class="btn btn-sm btn-primary">Lire et instruire</span>
                    </a>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Tous les courriers --}}
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white">
            <form method="GET" class="row g-2 align-items-center">
                <div class="col-auto"><h6 class="mb-0">Tous les courriers</h6></div>
                <div class="col-md-3 ms-auto">
                    <input type="text" name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Rechercher…">
                </div>
                <div class="col-md-2">
                    <select name="direction" class="form-select form-select-sm">
                        <option value="">Toutes directions</option>
                        @foreach(\App\Models\Courrier::DIRECTIONS as $dir)
                            <option value="{{ $dir }}" {{ request('direction') === $dir ? 'selected' : '' }}>{{ \App\Models\Courrier::label($dir) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="statut" class="form-select form-select-sm">
                        <option value="">Tous statuts</option>
                        @foreach(['enregistre' => 'Enregistré', 'en_attente_dg' => 'À présenter au DG', 'en_circulation' => 'En circulation', 'partiellement_traite' => 'Partiellement traité', 'traite' => 'Traité', 'classe' => 'Classé'] as $k => $l)
                            <option value="{{ $k }}" {{ request('statut') === $k ? 'selected' : '' }}>{{ $l }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-auto">
                    <button class="btn btn-sm btn-outline-secondary">Filtrer</button>
                </div>
            </form>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Référence</th><th>Type</th><th>Origine/Dest.</th><th>Objet</th><th>Statut</th><th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($tous as $courrier)
                        <tr class="{{ $courrier->isLate() ? 'table-danger' : '' }}">
                            <td class="fw-semibold">{{ $courrier->numero_reference }}</td>
                            <td>
                                @if($courrier->type === 'arrivee')<span class="badge bg-success">Arrivée</span>
                                @else<span class="badge bg-info text-dark">Départ</span>@endif
                                @if($courrier->priorite === 'urgente')<span class="badge bg-danger">!</span>@endif
                            </td>
                            <td>{{ $courrier->type === 'arrivee' ? $courrier->origine : $courrier->destinataire }}</td>
                            <td class="text-truncate" style="max-width:280px">{{ $courrier->objet }}</td>
                            <td>
                                <span class="badge bg-light text-dark border">{{ $courrier->statutLabel() }}</span>
                            </td>
                            <td><a href="{{ route('dg.courrier.show', $courrier->id) }}" class="btn btn-sm btn-outline-primary">Ouvrir</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-4">Aucun courrier.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($tous->hasPages())
            <div class="card-footer">{{ $tous->links() }}</div>
        @endif
    </div>
</div>
@endsection
