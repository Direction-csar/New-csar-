@extends('layouts.admin')

@section('title', $type === 'arrivee' ? 'Nouveau courrier arrivée' : 'Nouveau courrier départ')
@section('page-title', $type === 'arrivee' ? 'Enregistrer un courrier arrivée' : 'Enregistrer un courrier départ')

@section('content')
<div class="container-fluid py-3" style="max-width:900px">

    @if($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
            </ul>
        </div>
    @endif

    <div class="card border-0 shadow-sm">
        <div class="card-body">
            <p class="text-muted small mb-3">
                <i class="fas fa-info-circle me-1"></i>
                Le numéro d'ordre est généré automatiquement au format
                <strong>CSAR/{{ $type === 'arrivee' ? 'CE' : 'CS' }}/{{ now()->year }}/0001</strong>.
            </p>

            <form method="POST" action="{{ route('admin.courrier.store') }}" enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="type" value="{{ $type }}">

                <div class="row g-3">
                    @if($type === 'arrivee')
                        <div class="col-md-6">
                            <label class="form-label">Date de réception <span class="text-danger">*</span></label>
                            <input type="date" name="date_reception" class="form-control"
                                   value="{{ old('date_reception', now()->toDateString()) }}" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Origine (expéditeur) <span class="text-danger">*</span></label>
                            <input type="text" name="origine" class="form-control" value="{{ old('origine') }}"
                                   placeholder="CILSS, ministère, partenaire…" required>
                        </div>
                    @else
                        <div class="col-md-6">
                            <label class="form-label">Date d'envoi <span class="text-danger">*</span></label>
                            <input type="date" name="date_envoi" class="form-control"
                                   value="{{ old('date_envoi', now()->toDateString()) }}" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Destinataire <span class="text-danger">*</span></label>
                            <input type="text" name="destinataire" class="form-control" value="{{ old('destinataire') }}" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Service émetteur</label>
                            <input type="text" name="service_emetteur" class="form-control" value="{{ old('service_emetteur') }}"
                                   placeholder="Direction ou service à l'origine du courrier">
                        </div>
                    @endif

                    <div class="col-md-6">
                        <label class="form-label">Date figurant sur le courrier</label>
                        <input type="date" name="date_courrier" class="form-control" value="{{ old('date_courrier') }}">
                    </div>

                    <div class="col-12">
                        <label class="form-label">Objet <span class="text-danger">*</span></label>
                        <textarea name="objet" class="form-control" rows="2" required>{{ old('objet') }}</textarea>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Référence du courrier</label>
                        <input type="text" name="reference_courrier" class="form-control" value="{{ old('reference_courrier') }}"
                               placeholder="N° figurant sur le document">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Type de courrier</label>
                        <select name="type_courrier" class="form-select">
                            <option value="">—</option>
                            @foreach(['Invitation', 'Demande', 'Correspondance administrative', 'Note', 'Convocation', 'Rapport', 'Autre'] as $tc)
                                <option value="{{ $tc }}" {{ old('type_courrier') === $tc ? 'selected' : '' }}>{{ $tc }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Priorité <span class="text-danger">*</span></label>
                        <select name="priorite" class="form-select" required>
                            <option value="normale" {{ old('priorite', 'normale') === 'normale' ? 'selected' : '' }}>Normale</option>
                            <option value="urgente" {{ old('priorite') === 'urgente' ? 'selected' : '' }}>Urgente</option>
                            <option value="confidentielle" {{ old('priorite') === 'confidentielle' ? 'selected' : '' }}>Confidentielle</option>
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Échéance de traitement</label>
                        <input type="date" name="echeance" class="form-control" value="{{ old('echeance') }}">
                        <small class="text-muted">Au-delà de cette date, le courrier sera signalé en retard.</small>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Document numérisé (scan)</label>
                        <input type="file" name="document" class="form-control" accept=".pdf,.jpg,.jpeg,.png">
                        <small class="text-muted">PDF ou image, 10 Mo max. L'original est conservé.</small>
                    </div>

                    @if($type === 'arrivee')
                        <div class="col-12">
                            <label class="form-label">Circuit de lecture</label>
                            <div class="d-flex flex-wrap gap-3">
                                @foreach(\App\Models\Courrier::LECTURE_CIRCUIT as $key => $label)
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="lecture_circuit[]"
                                               value="{{ $key }}" id="lc_{{ $key }}"
                                               {{ in_array($key, old('lecture_circuit', [])) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="lc_{{ $key }}">{{ $label }}</label>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>

                <div class="mt-4 d-flex gap-2">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save me-1"></i> Enregistrer le courrier
                    </button>
                    <a href="{{ route('admin.courrier.index') }}" class="btn btn-outline-secondary">Annuler</a>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
