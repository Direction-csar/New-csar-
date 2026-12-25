@extends('layouts.admin')

@section('title', 'Courrier ' . $courrier->numero_reference)
@section('page-title', 'Courrier ' . $courrier->numero_reference)

@section('content')
<div class="container-fluid py-3">

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show">{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if(session('error') || $errors->any())
        <div class="alert alert-danger">{{ session('error') ?: $errors->first() }}</div>
    @endif

    <div class="row g-3">
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">
                        @if($courrier->type === 'arrivee')
                            <span class="badge bg-success me-2">Arrivée</span>
                        @else
                            <span class="badge bg-info text-dark me-2">Départ</span>
                        @endif
                        {{ $courrier->numero_reference }}
                        @if($courrier->priorite === 'urgente')
                            <span class="badge bg-danger">URGENT</span>
                        @elseif($courrier->priorite === 'confidentielle')
                            <span class="badge bg-dark">CONFIDENTIEL</span>
                        @endif
                    </h5>
                    <span class="badge bg-light text-dark border">{{ $courrier->statutLabel() }}</span>
                </div>
                <div class="card-body">
                    <table class="table table-sm table-borderless mb-0">
                        <tr>
                            <th class="text-muted" style="width:220px">Objet</th>
                            <td>{{ $courrier->objet }}</td>
                        </tr>
                        @if($courrier->type === 'arrivee')
                            <tr><th class="text-muted">Origine</th><td>{{ $courrier->origine }}</td></tr>
                            <tr><th class="text-muted">Date de réception</th><td>{{ optional($courrier->date_reception)->format('d/m/Y') }}</td></tr>
                        @else
                            <tr><th class="text-muted">Destinataire</th><td>{{ $courrier->destinataire }}</td></tr>
                            <tr><th class="text-muted">Date d'envoi</th><td>{{ optional($courrier->date_envoi)->format('d/m/Y') }}</td></tr>
                            @if($courrier->service_emetteur)
                                <tr><th class="text-muted">Service émetteur</th><td>{{ $courrier->service_emetteur }}</td></tr>
                            @endif
                        @endif
                        @if($courrier->date_courrier)
                            <tr><th class="text-muted">Date du courrier</th><td>{{ $courrier->date_courrier->format('d/m/Y') }}</td></tr>
                        @endif
                        @if($courrier->reference_courrier)
                            <tr><th class="text-muted">Référence du document</th><td>{{ $courrier->reference_courrier }}</td></tr>
                        @endif
                        @if($courrier->type_courrier)
                            <tr><th class="text-muted">Type</th><td>{{ $courrier->type_courrier }}</td></tr>
                        @endif
                        @if($courrier->echeance)
                            <tr>
                                <th class="text-muted">Échéance</th>
                                <td class="{{ $courrier->isLate() ? 'text-danger fw-bold' : '' }}">
                                    {{ $courrier->echeance->format('d/m/Y') }}
                                    @if($courrier->isLate()) — EN RETARD @endif
                                </td>
                            </tr>
                        @endif
                        @if($courrier->lecture_circuit)
                            <tr>
                                <th class="text-muted">Circuit de lecture</th>
                                <td>
                                    @foreach($courrier->lecture_circuit as $lc)
                                        <span class="badge bg-light text-dark border">{{ \App\Models\Courrier::LECTURE_CIRCUIT[$lc] ?? $lc }}</span>
                                    @endforeach
                                </td>
                            </tr>
                        @endif
                        <tr>
                            <th class="text-muted">Enregistré par</th>
                            <td>{{ $courrier->creator?->name ?? '—' }} le {{ $courrier->created_at->format('d/m/Y à H:i') }}</td>
                        </tr>
                    </table>

                    @if($courrier->file_path)
                        <a href="{{ route('admin.courrier.document', $courrier->id) }}" class="btn btn-sm btn-outline-primary mt-2">
                            <i class="fas fa-file-pdf me-1"></i> Consulter le document numérisé
                        </a>
                    @endif
                </div>
            </div>

            {{-- Circulations par direction --}}
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-header bg-white"><h6 class="mb-0">Suivi par direction</h6></div>
                <div class="card-body">
                    @forelse($courrier->circulations as $circulation)
                        <div class="border rounded p-3 mb-2">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <strong>{{ $circulation->direction }}</strong>
                                    <span class="badge bg-light text-dark border ms-2">{{ $circulation->statutLabel() }}</span>
                                </div>
                                <small class="text-muted">
                                    Instruit par {{ $circulation->instructor?->name ?? 'DG' }}
                                    le {{ optional($circulation->instructed_at)->format('d/m/Y à H:i') }}
                                </small>
                            </div>
                            @if($circulation->instructions)
                                <div class="mt-2">
                                    @foreach($circulation->instructionsLabels() as $label)
                                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle me-1">{{ $label }}</span>
                                    @endforeach
                                </div>
                            @endif
                            @if($circulation->instructions_particulieres)
                                <div class="mt-2 small">
                                    <em class="text-muted">Instructions particulières :</em> {{ $circulation->instructions_particulieres }}
                                </div>
                            @endif
                            <div class="mt-2 small text-muted">
                                @if($circulation->received_at) Réception accusée le {{ $circulation->received_at->format('d/m/Y à H:i') }} · @endif
                                @if($circulation->responded_at) Répondu le {{ $circulation->responded_at->format('d/m/Y à H:i') }} · @endif
                                @if($circulation->closed_at) Clôturé le {{ $circulation->closed_at->format('d/m/Y à H:i') }} @endif
                            </div>
                            @if($circulation->response_text)
                                <div class="mt-2 p-2 bg-light rounded small">
                                    <strong>Compte rendu :</strong> {{ Str::limit($circulation->response_text, 300) }}
                                </div>
                            @endif
                            @if($circulation->statut === 'difficulte' && $circulation->difficulte_text)
                                <div class="mt-2 p-2 bg-danger-subtle rounded small">
                                    <strong>Difficulté :</strong> {{ $circulation->difficulte_text }}
                                </div>
                            @endif
                        </div>
                    @empty
                        <p class="text-muted mb-0">Pas encore transmis à une direction par le DG.</p>
                    @endforelse
                </div>
            </div>

            {{-- Historique --}}
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white"><h6 class="mb-0">Historique complet</h6></div>
                <div class="card-body">
                    @forelse($courrier->events as $event)
                        <div class="d-flex gap-2 mb-2 small">
                            <span class="text-muted text-nowrap">{{ $event->created_at->format('d/m/Y H:i') }}</span>
                            <span>
                                {{ $event->details ?? $event->action }}
                                @if($event->user) <em class="text-muted">— {{ $event->user->name }}</em> @endif
                            </span>
                        </div>
                    @empty
                        <p class="text-muted mb-0">Aucun événement.</p>
                    @endforelse
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white"><h6 class="mb-0">Actions du bureau courrier</h6></div>
                <div class="card-body d-grid gap-2">
                    @if(in_array($courrier->statut, ['enregistre'], true))
                        <form method="POST" action="{{ route('admin.courrier.presenter-dg', $courrier->id) }}">
                            @csrf
                            <button class="btn btn-primary w-100">
                                <i class="fas fa-user-tie me-1"></i> Présenter au DG
                            </button>
                        </form>
                    @endif

                    <a href="{{ route('admin.courrier.fiche-pdf', $courrier->id) }}" class="btn btn-outline-secondary">
                        <i class="fas fa-print me-1"></i> Imprimer la fiche de circulation
                    </a>

                    <form method="POST" action="{{ route('admin.courrier.echeance', $courrier->id) }}" class="border rounded p-2">
                        @csrf
                        <label class="form-label small mb-1">Échéance de traitement</label>
                        <div class="input-group input-group-sm">
                            <input type="date" name="echeance" class="form-control"
                                   value="{{ optional($courrier->echeance)->toDateString() }}">
                            <button class="btn btn-outline-primary">Définir</button>
                        </div>
                    </form>

                    @if($courrier->statut !== 'classe')
                        <form method="POST" action="{{ route('admin.courrier.classer', $courrier->id) }}"
                              onsubmit="return confirm('Classer définitivement ce courrier aux archives ?')">
                            @csrf
                            <button class="btn btn-outline-dark w-100">
                                <i class="fas fa-archive me-1"></i> Classer le courrier
                            </button>
                        </form>
                    @endif
                </div>
            </div>

            <a href="{{ route('admin.courrier.index') }}" class="btn btn-link mt-2">
                <i class="fas fa-arrow-left me-1"></i> Retour au registre
            </a>
        </div>
    </div>
</div>
@endsection
