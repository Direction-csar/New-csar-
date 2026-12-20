@extends('layouts.dg-modern')

@section('title', 'Fiche de circulation — ' . $courrier->numero_reference)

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
            {{-- Identification du courrier --}}
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">
                        {{ $courrier->numero_reference }}
                        @if($courrier->priorite === 'urgente')<span class="badge bg-danger ms-1">URGENT</span>@endif
                        @if($courrier->priorite === 'confidentielle')<span class="badge bg-dark ms-1">CONFIDENTIEL</span>@endif
                    </h5>
                    <span class="badge bg-light text-dark border">{{ $courrier->statutLabel() }}</span>
                </div>
                <div class="card-body">
                    <table class="table table-sm table-borderless">
                        <tr><th class="text-muted" style="width:200px">Objet</th><td>{{ $courrier->objet }}</td></tr>
                        <tr>
                            <th class="text-muted">{{ $courrier->type === 'arrivee' ? 'Origine' : 'Destinataire' }}</th>
                            <td>{{ $courrier->type === 'arrivee' ? $courrier->origine : $courrier->destinataire }}</td>
                        </tr>
                        <tr>
                            <th class="text-muted">Date de {{ $courrier->type === 'arrivee' ? 'réception' : 'envoi' }}</th>
                            <td>{{ optional($courrier->date_reception ?? $courrier->date_envoi)->format('d/m/Y') }}</td>
                        </tr>
                        @if($courrier->reference_courrier)
                            <tr><th class="text-muted">Référence</th><td>{{ $courrier->reference_courrier }}</td></tr>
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
                    </table>
                    @if($courrier->file_path)
                        <a href="{{ route('dg.courrier.document', $courrier->id) }}" class="btn btn-outline-primary btn-sm" target="_blank">
                            <i class="fas fa-file-pdf me-1"></i> Consulter le document numérisé
                        </a>
                    @else
                        <span class="text-muted small">Aucun document numérisé joint.</span>
                    @endif
                </div>
            </div>

            {{-- Suivi des transmissions existantes --}}
            @if($courrier->circulations->isNotEmpty())
                <div class="card border-0 shadow-sm mb-3">
                    <div class="card-header bg-white"><h6 class="mb-0">Transmissions en cours et réponses des directions</h6></div>
                    <div class="card-body">
                        @foreach($courrier->circulations as $circulation)
                            <div class="border rounded p-3 mb-2 {{ $circulation->statut === 'difficulte' ? 'border-danger' : '' }}">
                                <div class="d-flex justify-content-between">
                                    <strong>{{ $circulation->direction }}</strong>
                                    <span class="badge bg-light text-dark border">{{ $circulation->statutLabel() }}</span>
                                </div>
                                @if($circulation->instructions)
                                    <div class="mt-1">
                                        @foreach($circulation->instructionsLabels() as $label)
                                            <span class="badge bg-primary-subtle text-primary border me-1">{{ $label }}</span>
                                        @endforeach
                                    </div>
                                @endif
                                <div class="small text-muted mt-1">
                                    Instruit le {{ optional($circulation->instructed_at)->format('d/m/Y à H:i') }}
                                    @if($circulation->received_at) · réception accusée le {{ $circulation->received_at->format('d/m/Y H:i') }} @endif
                                    @if($circulation->responded_at) · répondu le {{ $circulation->responded_at->format('d/m/Y H:i') }} @endif
                                </div>
                                @if($circulation->response_text)
                                    <div class="mt-2 p-2 bg-light rounded small">
                                        <strong>Compte rendu :</strong><br>{{ $circulation->response_text }}
                                        @if($circulation->response_file_path)
                                            <br><a href="{{ route('dg.courrier.reponse-document', [$courrier->id, $circulation->id]) }}" class="small">
                                                <i class="fas fa-paperclip me-1"></i>{{ $circulation->response_file_name ?? 'Pièce jointe' }}
                                            </a>
                                        @endif
                                    </div>
                                @endif
                                @if($circulation->statut === 'difficulte' && $circulation->difficulte_text)
                                    <div class="mt-2 p-2 bg-danger-subtle rounded small">
                                        <strong>Difficulté signalée :</strong> {{ $circulation->difficulte_text }}
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            {{-- Historique --}}
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white"><h6 class="mb-0">Historique complet</h6></div>
                <div class="card-body">
                    @forelse($courrier->events as $event)
                        <div class="d-flex gap-2 mb-2 small">
                            <span class="text-muted text-nowrap">{{ $event->created_at->format('d/m/Y H:i') }}</span>
                            <span>{{ $event->details ?? $event->action }}
                                @if($event->user) <em class="text-muted">— {{ $event->user->name }}</em> @endif
                            </span>
                        </div>
                    @empty
                        <p class="text-muted mb-0">Aucun événement.</p>
                    @endforelse
                </div>
            </div>
        </div>

        {{-- FICHE DE CIRCULATION --}}
        <div class="col-lg-5">
            @if($courrier->statut !== 'classe')
                <div class="card border-0 shadow-sm border-start border-primary border-3 sticky-top" style="top:1rem">
                    <div class="card-header bg-primary text-white">
                        <h6 class="mb-0"><i class="fas fa-route me-1"></i> Fiche de circulation</h6>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="{{ route('dg.courrier.transmettre', $courrier->id) }}">
                            @csrf

                            <div class="mb-3">
                                <label class="form-label fw-semibold">Destinataires <span class="text-danger">*</span></label>
                                <small class="text-muted d-block mb-1">Un même courrier peut être transmis à plusieurs directions — chacune aura son suivi indépendant.</small>
                                @php $dejaTransmis = $courrier->circulations->pluck('direction')->all(); @endphp
                                {{-- Grille reproduisant la fiche de circulation papier : directions, cellules, inspections régionales, autres --}}
                                @foreach(\App\Models\Courrier::GROUPES as $groupe => $groupeLabel)
                                    <div class="mb-2">
                                        <small class="fw-bold text-uppercase text-muted" style="font-size:.7rem">{{ $groupeLabel }}</small>
                                        <div class="row g-0 border rounded">
                                            @foreach(\App\Models\Courrier::DESTINATAIRES as $code => $dest)
                                                @if($dest[1] === $groupe && $dest[2] !== null || $dest[1] === $groupe && $code === 'DGCSAR')
                                                    <div class="{{ $groupe === 'inspections' ? 'col-4' : 'col-6' }} border-bottom">
                                                        <div class="form-check py-1 px-1" style="margin-left:.2rem">
                                                            <input class="form-check-input" type="checkbox" name="destinataires[]"
                                                                   value="{{ $code }}" id="dest_{{ str_replace('/', '_', $code) }}"
                                                                   {{ in_array($code, $dejaTransmis) ? 'disabled' : '' }}>
                                                            <label class="form-check-label" for="dest_{{ str_replace('/', '_', $code) }}" style="font-size:.82rem" title="{{ $dest[0] }}">
                                                                <strong>{{ $code }}</strong>
                                                                @if($groupe !== 'inspections' && $dest[0] !== $code)
                                                                    <small class="text-muted d-block" style="font-size:.68rem;line-height:1.1">{{ $dest[0] }}</small>
                                                                @endif
                                                                @if(in_array($code, $dejaTransmis))<small class="text-success">✓ transmis</small>@endif
                                                            </label>
                                                        </div>
                                                    </div>
                                                @endif
                                            @endforeach
                                        </div>
                                    </div>
                                @endforeach
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-semibold">Instructions de circulation</label>
                                <div class="row">
                                    @foreach($instructionsDisponibles as $key => $label)
                                        <div class="col-6">
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" name="instructions[]"
                                                       value="{{ $key }}" id="inst_{{ $key }}">
                                                <label class="form-check-label small" for="inst_{{ $key }}">{{ $label }}</label>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-semibold">Instructions particulières</label>
                                <textarea name="instructions_particulieres" class="form-control" rows="3"
                                          placeholder="Consigne libre, comme annotée à la main sur la fiche papier…">{{ old('instructions_particulieres') }}</textarea>
                            </div>

                            <div class="form-check mb-3">
                                <input class="form-check-input" type="checkbox" name="urgence" value="1" id="urgence">
                                <label class="form-check-label text-danger fw-semibold" for="urgence">
                                    <i class="fas fa-exclamation-triangle me-1"></i> Signaler le caractère urgent
                                </label>
                            </div>

                            <button type="submit" class="btn btn-primary w-100">
                                <i class="fas fa-paper-plane me-1"></i> Transmettre aux directions
                            </button>
                            <small class="text-muted d-block mt-2 text-center">
                                La fiche conservera votre nom, la date et l'heure de l'instruction.
                            </small>
                        </form>
                    </div>
                </div>
            @else
                <div class="alert alert-secondary">Ce courrier est classé aux archives.</div>
            @endif

            <a href="{{ route('dg.courrier.index') }}" class="btn btn-link mt-2">
                <i class="fas fa-arrow-left me-1"></i> Retour au tableau de bord
            </a>
        </div>
    </div>
</div>
@endsection
