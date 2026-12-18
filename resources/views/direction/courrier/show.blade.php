@extends('layouts.direction-portal')

@php
    $courrier = $circulation->courrier;
    $base = 'courrier.' . strtolower($direction) . '.';
@endphp

@section('title', 'Courrier ' . $courrier->numero_reference)
@section('page-title', 'Traitement du courrier ' . $courrier->numero_reference)

@section('content')
<div class="container-fluid py-3">

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show">{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger">
            @foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach
        </div>
    @endif

    <div class="row g-3">
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">
                        {{ $courrier->numero_reference }}
                        @if($courrier->priorite === 'urgente')<span class="badge bg-danger ms-1">URGENT</span>@endif
                    </h5>
                    <span class="badge bg-light text-dark border">{{ $circulation->statutLabel() }}</span>
                </div>
                <div class="card-body">
                    <table class="table table-sm table-borderless">
                        <tr><th class="text-muted" style="width:180px">Objet</th><td>{{ $courrier->objet }}</td></tr>
                        <tr><th class="text-muted">Origine</th><td>{{ $courrier->origine ?? $courrier->destinataire }}</td></tr>
                        <tr><th class="text-muted">Date</th><td>{{ optional($courrier->date_reception ?? $courrier->date_envoi)->format('d/m/Y') }}</td></tr>
                        @if($courrier->echeance)
                            <tr>
                                <th class="text-muted">Échéance</th>
                                <td class="{{ $courrier->isLate() ? 'text-danger fw-bold' : '' }}">
                                    {{ $courrier->echeance->format('d/m/Y') }}
                                    @if($courrier->isLate()) — EN RETARD @endif
                                </td>
                            </tr>
                        @endif
                    </table>
                    @if($courrier->file_path)
                        <a href="{{ route($base . 'document', $circulation->id) }}" class="btn btn-outline-primary btn-sm" target="_blank">
                            <i class="fas fa-file-pdf me-1"></i> Consulter le courrier original
                        </a>
                    @endif
                </div>
            </div>

            {{-- Instructions du DG --}}
            <div class="card border-0 shadow-sm mb-3 border-start border-primary border-3">
                <div class="card-header bg-white"><h6 class="mb-0 text-primary">Instructions du Directeur général</h6></div>
                <div class="card-body">
                    <div class="small text-muted mb-2">
                        Instruit par {{ $circulation->instructor?->name ?? 'le DG' }}
                        le {{ optional($circulation->instructed_at)->format('d/m/Y à H:i') }}
                    </div>
                    @if($circulation->instructions)
                        <div class="mb-2">
                            @foreach($circulation->instructionsLabels() as $label)
                                <span class="badge bg-primary-subtle text-primary border me-1">{{ $label }}</span>
                            @endforeach
                        </div>
                    @endif
                    @if($circulation->instructions_particulieres)
                        <div class="p-2 bg-light rounded">
                            <strong class="small">Instructions particulières :</strong><br>
                            {{ $circulation->instructions_particulieres }}
                        </div>
                    @endif
                </div>
            </div>

            {{-- Historique --}}
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white"><h6 class="mb-0">Historique</h6></div>
                <div class="card-body">
                    @forelse($courrier->events as $event)
                        <div class="d-flex gap-2 mb-2 small">
                            <span class="text-muted text-nowrap">{{ $event->created_at->format('d/m/Y H:i') }}</span>
                            <span>{{ $event->details ?? $event->action }}</span>
                        </div>
                    @empty
                        <p class="text-muted mb-0">Aucun événement.</p>
                    @endforelse
                </div>
            </div>
        </div>

        {{-- Actions de la direction --}}
        <div class="col-lg-5">
            <div class="card border-0 shadow-sm sticky-top" style="top:1rem">
                <div class="card-header bg-white"><h6 class="mb-0">Vos actions</h6></div>
                <div class="card-body d-grid gap-2">

                    @if($circulation->statut === 'transmis')
                        <form method="POST" action="{{ route($base . 'accuser', $circulation->id) }}">
                            @csrf
                            <button class="btn btn-primary w-100">
                                <i class="fas fa-check me-1"></i> Accuser réception
                            </button>
                        </form>
                    @endif

                    @if(in_array($circulation->statut, ['transmis', 'accuse_reception'], true))
                        <form method="POST" action="{{ route($base . 'demarrer', $circulation->id) }}">
                            @csrf
                            <button class="btn btn-info text-white w-100">
                                <i class="fas fa-play me-1"></i> Marquer le traitement en cours
                            </button>
                        </form>
                    @endif

                    @if(in_array($circulation->statut, ['accuse_reception', 'en_cours', 'difficulte'], true))
                        {{-- Dépôt du compte rendu --}}
                        <div class="border rounded p-3">
                            <h6 class="small fw-bold mb-2">Déposer une réponse / un compte rendu</h6>
                            <form method="POST" action="{{ route($base . 'repondre', $circulation->id) }}" enctype="multipart/form-data">
                                @csrf
                                <textarea name="response_text" class="form-control form-control-sm mb-2" rows="3"
                                          placeholder="Compte rendu du traitement, suite donnée…" required>{{ old('response_text') }}</textarea>
                                <input type="file" name="response_file" class="form-control form-control-sm mb-2" accept=".pdf,.jpg,.jpeg,.png">
                                <button class="btn btn-success btn-sm w-100">
                                    <i class="fas fa-reply me-1"></i> Déposer le compte rendu
                                </button>
                            </form>
                        </div>
                    @endif

                    @if($circulation->statut === 'repondu')
                        <div class="alert alert-success small mb-0">
                            <i class="fas fa-check-circle me-1"></i> Compte rendu déposé le {{ optional($circulation->responded_at)->format('d/m/Y à H:i') }}.
                            @if($circulation->response_file_path)
                                <br><a href="{{ route($base . 'reponse-document', $circulation->id) }}" class="small">
                                    <i class="fas fa-paperclip me-1"></i>{{ $circulation->response_file_name ?? 'Pièce jointe' }}
                                </a>
                            @endif
                        </div>
                        <form method="POST" action="{{ route($base . 'cloturer', $circulation->id) }}">
                            @csrf
                            <button class="btn btn-dark w-100">
                                <i class="fas fa-archive me-1"></i> Clôturer le traitement
                            </button>
                        </form>
                    @endif

                    @if($circulation->statut === 'cloture')
                        <div class="alert alert-secondary small mb-0">
                            <i class="fas fa-archive me-1"></i> Traitement clôturé le {{ optional($circulation->closed_at)->format('d/m/Y à H:i') }}.
                        </div>
                    @endif

                    @if(in_array($circulation->statut, ['accuse_reception', 'en_cours'], true))
                        {{-- Signalement de difficulté --}}
                        <div class="border border-warning rounded p-3">
                            <h6 class="small fw-bold mb-2 text-warning">Signaler une difficulté</h6>
                            <form method="POST" action="{{ route($base . 'difficulte', $circulation->id) }}">
                                @csrf
                                <textarea name="difficulte_text" class="form-control form-control-sm mb-2" rows="2"
                                          placeholder="Décrivez la difficulté rencontrée…" required></textarea>
                                <button class="btn btn-warning btn-sm w-100">
                                    <i class="fas fa-exclamation-triangle me-1"></i> Signaler au DG
                                </button>
                            </form>
                        </div>
                    @endif

                    @if($circulation->statut === 'difficulte')
                        <div class="alert alert-warning small mb-0">
                            <strong>Difficulté signalée :</strong> {{ $circulation->difficulte_text }}
                        </div>
                        <form method="POST" action="{{ route($base . 'reprendre', $circulation->id) }}">
                            @csrf
                            <button class="btn btn-outline-primary w-100">
                                <i class="fas fa-redo me-1"></i> Reprendre le traitement
                            </button>
                        </form>
                    @endif
                </div>
            </div>

            <a href="{{ route($base . 'index') }}" class="btn btn-link mt-2">
                <i class="fas fa-arrow-left me-1"></i> Retour à la liste
            </a>
        </div>
    </div>
</div>
@endsection
