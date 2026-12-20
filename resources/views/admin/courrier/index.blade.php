@extends('layouts.admin')

@section('title', 'Gestion du courrier')
@section('page-title', 'Gestion du courrier')

@section('content')
<div class="container-fluid py-3">

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show">{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="card border-0 shadow-sm text-center p-3">
                <div class="fs-2 fw-bold text-primary">{{ $compteurs['en_attente_dg'] }}</div>
                <div class="text-muted small">À présenter au DG</div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm text-center p-3">
                <div class="fs-2 fw-bold text-info">{{ $compteurs['en_circulation'] }}</div>
                <div class="text-muted small">En circulation</div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm text-center p-3">
                <div class="fs-2 fw-bold text-danger">{{ $compteurs['en_retard'] }}</div>
                <div class="text-muted small">En retard</div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm text-center p-3">
                <div class="fs-2 fw-bold text-warning">{{ $compteurs['urgents'] }}</div>
                <div class="text-muted small">Urgents</div>
            </div>
        </div>
    </div>

    <div class="d-flex flex-wrap gap-2 mb-3">
        <a href="{{ route('admin.courrier.create', ['type' => 'arrivee']) }}" class="btn btn-primary">
            <i class="fas fa-inbox me-1"></i> Nouveau courrier arrivée
        </a>
        <a href="{{ route('admin.courrier.create', ['type' => 'depart']) }}" class="btn btn-outline-primary">
            <i class="fas fa-paper-plane me-1"></i> Nouveau courrier départ
        </a>
    </div>

    <ul class="nav nav-tabs mb-3">
        @foreach([
            'tous' => 'Tous', 'arrivee' => 'Arrivées', 'depart' => 'Départs',
            'en_attente_dg' => 'À présenter au DG', 'en_circulation' => 'En circulation',
            'traites' => 'Traités', 'classes' => 'Classés', 'urgents' => 'Urgents', 'en_retard' => 'En retard',
        ] as $key => $label)
            <li class="nav-item">
                <a class="nav-link {{ $onglet === $key ? 'active' : '' }}"
                   href="{{ route('admin.courrier.index', ['onglet' => $key]) }}">{{ $label }}</a>
            </li>
        @endforeach
    </ul>

    <form method="GET" class="row g-2 mb-3">
        <input type="hidden" name="onglet" value="{{ $onglet }}">
        <div class="col-md-5">
            <input type="text" name="q" value="{{ request('q') }}" class="form-control"
                   placeholder="Rechercher : numéro, objet, origine, destinataire…">
        </div>
        <div class="col-md-3">
            <select name="direction" class="form-select">
                <option value="">Toutes directions</option>
                @foreach(\App\Models\Courrier::DIRECTIONS as $dir)
                    <option value="{{ $dir }}" {{ request('direction') === $dir ? 'selected' : '' }}>{{ \App\Models\Courrier::label($dir) }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <button class="btn btn-outline-secondary w-100"><i class="fas fa-search me-1"></i> Rechercher</button>
        </div>
    </form>

    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Référence</th>
                        <th>Type</th>
                        <th>Origine / Destinataire</th>
                        <th>Objet</th>
                        <th>Date</th>
                        <th>Priorité</th>
                        <th>Statut</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($courriers as $courrier)
                        <tr class="{{ $courrier->isLate() ? 'table-danger' : '' }}">
                            <td class="fw-semibold">{{ $courrier->numero_reference }}</td>
                            <td>
                                @if($courrier->type === 'arrivee')
                                    <span class="badge bg-success">Arrivée</span>
                                @else
                                    <span class="badge bg-info text-dark">Départ</span>
                                @endif
                            </td>
                            <td>{{ $courrier->type === 'arrivee' ? $courrier->origine : $courrier->destinataire }}</td>
                            <td class="text-truncate" style="max-width:260px">{{ $courrier->objet }}</td>
                            <td>{{ optional($courrier->date_reception ?? $courrier->date_envoi)->format('d/m/Y') }}</td>
                            <td>
                                @if($courrier->priorite === 'urgente')
                                    <span class="badge bg-danger">Urgente</span>
                                @elseif($courrier->priorite === 'confidentielle')
                                    <span class="badge bg-dark">Confidentielle</span>
                                @else
                                    <span class="badge bg-secondary">Normale</span>
                                @endif
                            </td>
                            <td>
                                <span class="badge bg-light text-dark border">{{ $courrier->statutLabel() }}</span>
                                @if($courrier->circulations_count)
                                    <small class="text-muted d-block">{{ $courrier->circulations_count }} direction(s)</small>
                                @endif
                            </td>
                            <td>
                                <a href="{{ route('admin.courrier.show', $courrier->id) }}" class="btn btn-sm btn-outline-primary">Ouvrir</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center text-muted py-4">Aucun courrier trouvé.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($courriers->hasPages())
            <div class="card-footer">{{ $courriers->links() }}</div>
        @endif
    </div>
</div>
@endsection
