@extends('layouts.direction-portal')

@section('title', 'Courriers affectés — ' . ($codeLabel ?? $direction))
@section('page-title', 'Courriers affectés — ' . ($codeLabel ?? strtoupper($direction)))

@section('content')
<div class="container-fluid py-3">

    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card border-0 shadow-sm text-center p-3">
                <div class="fs-2 fw-bold text-primary">{{ $compteurs['a_accuser'] }}</div>
                <div class="text-muted small">À accuser réception</div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm text-center p-3">
                <div class="fs-2 fw-bold text-info">{{ $compteurs['en_cours'] }}</div>
                <div class="text-muted small">Traitement en cours</div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm text-center p-3">
                <div class="fs-2 fw-bold text-warning">{{ $compteurs['a_repondre'] }}</div>
                <div class="text-muted small">En attente de réponse</div>
            </div>
        </div>
    </div>

    <ul class="nav nav-tabs mb-3">
        <li class="nav-item"><a class="nav-link {{ !$statut ? 'active' : '' }}" href="{{ route("courrier." . strtolower($direction) . ".index") }}">Tous</a></li>
        <li class="nav-item"><a class="nav-link {{ $statut === 'transmis' ? 'active' : '' }}" href="?statut=transmis">Nouveaux</a></li>
        <li class="nav-item"><a class="nav-link {{ $statut === 'en_cours' ? 'active' : '' }}" href="?statut=en_cours">En cours</a></li>
        <li class="nav-item"><a class="nav-link {{ $statut === 'repondu' ? 'active' : '' }}" href="?statut=repondu">Répondus</a></li>
        <li class="nav-item"><a class="nav-link {{ $statut === 'difficulte' ? 'active' : '' }}" href="?statut=difficulte">Difficultés</a></li>
    </ul>

    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Référence</th><th>Origine</th><th>Objet</th><th>Instructions du DG</th><th>Statut</th><th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($circulations as $circulation)
                        @php $courrier = $circulation->courrier; @endphp
                        <tr class="{{ $courrier->isLate() ? 'table-danger' : '' }}">
                            <td class="fw-semibold">
                                {{ $courrier->numero_reference }}
                                @if($courrier->priorite === 'urgente')<span class="badge bg-danger ms-1">URGENT</span>@endif
                            </td>
                            <td>{{ $courrier->origine }}</td>
                            <td class="text-truncate" style="max-width:220px">{{ $courrier->objet }}</td>
                            <td>
                                @foreach(array_slice($circulation->instructionsLabels(), 0, 3) as $label)
                                    <span class="badge bg-primary-subtle text-primary border me-1 small">{{ $label }}</span>
                                @endforeach
                                @if(count($circulation->instructionsLabels()) > 3)<small class="text-muted">…</small>@endif
                            </td>
                            <td><span class="badge bg-light text-dark border">{{ $circulation->statutLabel() }}</span></td>
                            <td>
                                <a href="{{ route("courrier." . strtolower($direction) . ".show", $circulation->id) }}" class="btn btn-sm btn-outline-primary">Traiter</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-4">
                            @if(empty($codes))
                                Votre compte n'est rattaché à aucune région ou cellule : contactez l'administrateur pour qu'il renseigne votre rattachement.
                            @else
                                Aucun courrier affecté pour le moment.
                            @endif
                        </td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($circulations->hasPages())
            <div class="card-footer">{{ $circulations->links() }}</div>
        @endif
    </div>
</div>
@endsection
