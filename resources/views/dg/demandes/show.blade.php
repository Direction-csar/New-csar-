@extends('layouts.dg-modern')

@section('title', 'Détails de la Demande')
@section('page-title', 'Détails de la Demande - Vue DG')

@section('content')
<div class="container-fluid">
    <!-- Header -->
    <div class="row mb-3">
        <div class="col-12">
            <div class="card-modern p-3">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h1 class="h4 mb-1 text-dark fw-bold">
                            <i class="fas fa-eye me-2 text-primary"></i>
                            Détails de la Demande
                        </h1>
                        <p class="text-muted mb-0 small">
                            Consultation détaillée - {{ now()->format('d/m/Y H:i') }}
                        </p>
                    </div>
                    <div class="d-flex gap-2">
                        <a href="{{ route('dg.demandes.index') }}" class="btn btn-outline-primary btn-modern btn-sm">
                            <i class="fas fa-arrow-left me-1"></i>Retour
                        </a>
                        @if(in_array($demande->workflow_status, ['en_revue', 'document_attente', 'signee', 'scannee'], true))
                        <button class="btn btn-warning-modern btn-modern btn-sm" onclick="complementRequest({{ $demande->id }})">
                            <i class="fas fa-file-circle-plus me-1"></i>Demander des compléments
                        </button>
                        @endif
                        @if(in_array($demande->workflow_status, ['transmise_dg', 'signee', 'scannee', 'validee_dg'], true))
                        <button class="btn btn-success-modern btn-modern btn-sm" onclick="approveRequest({{ $demande->id }})">
                            <i class="fas fa-check me-1"></i>Approuver
                        </button>
                        <button class="btn btn-danger-modern btn-modern btn-sm" onclick="rejectRequest({{ $demande->id }})">
                            <i class="fas fa-times me-1"></i>Rejeter
                        </button>
                        <button class="btn btn-outline-secondary btn-modern btn-sm" onclick="cancelRequest({{ $demande->id }})">
                            <i class="fas fa-ban me-1"></i>Annuler la procédure
                        </button>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Informations de la demande -->
    <div class="row">
        <div class="col-lg-8 mb-3">
            <div class="card-modern p-3">
                <h6 class="mb-3 fw-bold">
                    <i class="fas fa-info-circle me-2 text-primary"></i>
                    Informations Générales
                </h6>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label fw-bold">Code de Suivi</label>
                        <div class="p-2 bg-light rounded">
                            <span class="badge bg-primary fs-6">{{ $demande->tracking_code ?? 'N/A' }}</span>
                        </div>
                    </div>

                    <div class="col-md-6 mb-3">
                        <label class="form-label fw-bold">Statut</label>
                        <div class="p-2">
                            {!! $demande->workflow_status_badge !!}
                        </div>
                    </div>

                    <div class="col-md-6 mb-3">
                        <label class="form-label fw-bold">Type de Demande</label>
                        <div class="p-2 bg-light rounded">
                            <i class="fas fa-tag me-2"></i>{{ ucfirst(str_replace('_', ' ', $demande->type ?? 'N/A')) }}
                        </div>
                    </div>

                    <div class="col-md-6 mb-3">
                        <label class="form-label fw-bold">Urgence</label>
                        <div class="p-2">
                            @if($demande->urgency == 'haute')
                                <span class="badge bg-danger fs-6">Haute</span>
                            @elseif($demande->urgency == 'moyenne')
                                <span class="badge bg-warning fs-6">Moyenne</span>
                            @elseif($demande->urgency == 'basse')
                                <span class="badge bg-success fs-6">Basse</span>
                            @else
                                <span class="badge bg-secondary fs-6">{{ $demande->urgency ?? 'N/A' }}</span>
                            @endif
                        </div>
                    </div>

                    <div class="col-12 mb-3">
                        <label class="form-label fw-bold">Objet</label>
                        <div class="p-2 bg-light rounded">
                            {{ $demande->subject ?? 'N/A' }}
                        </div>
                    </div>

                    <div class="col-12 mb-3">
                        <label class="form-label fw-bold">Description</label>
                        <div class="p-2 bg-light rounded" style="min-height: 100px;">
                            {{ $demande->description ?? 'N/A' }}
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4 mb-3">
            <div class="card-modern p-3">
                <h6 class="mb-3 fw-bold">
                    <i class="fas fa-user me-2 text-success"></i>
                    Informations du Demandeur
                </h6>

                <div class="mb-3">
                    <label class="form-label fw-bold">Nom Complet</label>
                    <div class="p-2 bg-light rounded">
                        <i class="fas fa-user me-2"></i>{{ $demande->full_name ?? 'N/A' }}
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-bold">Email</label>
                    <div class="p-2 bg-light rounded">
                        <i class="fas fa-envelope me-2"></i>{{ $demande->email ?? 'N/A' }}
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-bold">Téléphone</label>
                    <div class="p-2 bg-light rounded">
                        <i class="fas fa-phone me-2"></i>{{ $demande->phone ?? 'N/A' }}
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-bold">Adresse</label>
                    <div class="p-2 bg-light rounded">
                        <i class="fas fa-map-marker-alt me-2"></i>{{ $demande->address ?? 'N/A' }}
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-bold">Région</label>
                    <div class="p-2 bg-light rounded">
                        <i class="fas fa-globe me-2"></i>{{ $demande->region ?? 'N/A' }}
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-bold">Contact Préféré</label>
                    <div class="p-2 bg-light rounded">
                        <i class="fas fa-comments me-2"></i>{{ ucfirst($demande->preferred_contact ?? 'N/A') }}
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Dates et Traitement -->
    <div class="row">
        <div class="col-lg-6 mb-3">
            <div class="card-modern p-3">
                <h6 class="mb-3 fw-bold">
                    <i class="fas fa-calendar me-2 text-info"></i>
                    Dates
                </h6>

                <div class="mb-3">
                    <label class="form-label fw-bold">Date de Demande</label>
                    <div class="p-2 bg-light rounded">
                        <i class="fas fa-calendar-plus me-2"></i>{{ \Carbon\Carbon::parse($demande->request_date ?? $demande->created_at)->format('d/m/Y H:i') }}
                    </div>
                </div>

                @if($demande->processed_date)
                <div class="mb-3">
                    <label class="form-label fw-bold">Date de Traitement</label>
                    <div class="p-2 bg-light rounded">
                        <i class="fas fa-calendar-check me-2"></i>{{ \Carbon\Carbon::parse($demande->processed_date)->format('d/m/Y H:i') }}
                    </div>
                </div>
                @endif
            </div>
        </div>

        <div class="col-lg-6 mb-3">
            <div class="card-modern p-3">
                <h6 class="mb-3 fw-bold">
                    <i class="fas fa-cogs me-2 text-warning"></i>
                    Traitement
                </h6>

                @if($demande->assigned_to)
                <div class="mb-3">
                    <label class="form-label fw-bold">Assigné à</label>
                    <div class="p-2 bg-light rounded">
                        <i class="fas fa-user-tie me-2"></i>{{ $demande->user->name ?? 'Utilisateur #' . $demande->assigned_to }}
                    </div>
                </div>
                @endif

                @if($demande->admin_comment)
                <div class="mb-3">
                    <label class="form-label fw-bold">Commentaire Admin</label>
                    <div class="p-2 bg-light rounded" style="min-height: 80px;">
                        <i class="fas fa-comment me-2"></i>{{ $demande->admin_comment }}
                    </div>
                </div>
                @endif
            </div>
        </div>
    </div>

    <!-- Transmission DTL -->
    @if($demande->dtl_transmitted_at)
    <div class="row">
        <div class="col-12 mb-3">
            <div class="card-modern p-3">
                <h6 class="mb-3 fw-bold">
                    <i class="fas fa-share-square me-2 text-success"></i>
                    Transmission DTL
                </h6>
                <div class="row">
                    <div class="col-md-4 mb-2">
                        <label class="form-label fw-bold">Transmise le</label>
                        <div class="p-2 bg-light rounded">
                            {{ \Carbon\Carbon::parse($demande->dtl_transmitted_at)->format('d/m/Y H:i') }}
                        </div>
                    </div>
                    <div class="col-md-8 mb-2">
                        <label class="form-label fw-bold">Instructions DTL</label>
                        <div class="p-2 bg-light rounded">
                            {{ $demande->dtl_instructions ?: 'Aucune instruction enregistrée' }}
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    @endif

    <!-- Historique du workflow -->
    <div class="row">
        <div class="col-12 mb-3">
            <div class="card-modern p-3">
                <h6 class="mb-3 fw-bold">
                    <i class="fas fa-history me-2 text-info"></i>
                    Historique du workflow
                </h6>
                @php $history = collect($demande->workflow_history ?? [])->filter(fn ($e) => is_array($e) && !empty($e['timestamp'])); @endphp
                @if($history->isNotEmpty())
                    <div class="table-responsive">
                        <table class="table table-sm table-hover align-middle">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Action</th>
                                    <th>Commentaire</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($history->sortByDesc('timestamp') as $entry)
                                <tr>
                                    <td class="text-nowrap"><small>{{ \Carbon\Carbon::parse($entry['timestamp'])->format('d/m/Y H:i') }}</small></td>
                                    <td><span class="badge bg-light text-dark small">{{ $entry['action'] ?? '—' }}</span></td>
                                    <td><small>{{ $entry['comment'] ?? '—' }}</small></td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <p class="text-muted small mb-0">Aucune entrée d'historique enregistrée pour ce dossier.</p>
                @endif
            </div>
        </div>
    </div>
</div>

<!-- Modale de rejet -->
<div class="modal fade" id="complementModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form id="complementForm" novalidate>
                <div class="modal-header">
                    <h5 class="modal-title">Demander des pièces complémentaires</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
                </div>
                <div class="modal-body">
                    <label for="complementReason" class="form-label fw-bold">Motif adressé au demandeur <span class="text-danger">*</span></label>
                    <textarea id="complementReason" class="form-control" rows="4" maxlength="1000" required></textarea>
                    <div class="form-text">Minimum 10 caractères. Ce message est visible par le demandeur dans son suivi.</div>
                    <div class="invalid-feedback">Le motif est obligatoire (10 caractères minimum).</div>
                    <div id="complementServerError" class="alert alert-danger mt-3 d-none" role="alert"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Annuler</button>
                    <button type="submit" class="btn btn-warning">Envoyer la demande</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="rejectModal" tabindex="-1" aria-labelledby="rejectModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form id="rejectForm" novalidate>
                <div class="modal-header">
                    <h5 class="modal-title" id="rejectModalLabel">Rejeter la demande</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
                </div>
                <div class="modal-body">
                    <label for="rejectReason" class="form-label fw-bold">Motif du rejet <span class="text-danger">*</span></label>
                    <textarea id="rejectReason" class="form-control" rows="4" maxlength="1000" required aria-describedby="rejectReasonHelp"></textarea>
                    <div id="rejectReasonHelp" class="form-text">Minimum 10 caractères. Le motif est conservé dans l'historique du dossier.</div>
                    <div class="invalid-feedback" id="rejectReasonError">Le motif est obligatoire (10 caractères minimum).</div>
                    <div id="rejectServerError" class="alert alert-danger mt-3 d-none" role="alert"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Annuler</button>
                    <button type="submit" class="btn btn-danger" id="rejectSubmit">
                        <span class="spinner-border spinner-border-sm d-none me-1" role="status" aria-hidden="true" id="rejectSpinner"></span>
                        Confirmer le rejet
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
<!-- Modale d'annulation de la procédure -->
<div class="modal fade" id="cancelModal" tabindex="-1" aria-labelledby="cancelModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form id="cancelForm" novalidate>
                <div class="modal-header">
                    <h5 class="modal-title" id="cancelModalLabel">Annuler la procédure</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-warning py-2">
                        <i class="fas fa-info-circle me-1"></i>
                        L'annulation met fin à la procédure pour un motif administratif. Elle est distincte du rejet : aucun ticket de distribution ne pourra être émis.
                    </div>
                    <label for="cancelReason" class="form-label fw-bold">Motif de l'annulation <span class="text-danger">*</span></label>
                    <textarea id="cancelReason" class="form-control" rows="4" maxlength="1000" required aria-describedby="cancelReasonHelp"></textarea>
                    <div id="cancelReasonHelp" class="form-text">Minimum 10 caractères. Le motif est enregistré et visible dans le suivi du demandeur.</div>
                    <div class="invalid-feedback" id="cancelReasonError">Le motif est obligatoire (10 caractères minimum).</div>
                    <div id="cancelServerError" class="alert alert-danger mt-3 d-none" role="alert"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Fermer</button>
                    <button type="submit" class="btn btn-secondary" id="cancelSubmit">
                        <span class="spinner-border spinner-border-sm d-none me-1" role="status" aria-hidden="true" id="cancelSpinner"></span>
                        Confirmer l'annulation
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
<!-- Modale d'approbation -->
<div class="modal fade" id="approveModal" tabindex="-1" aria-labelledby="approveModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form id="approveForm" novalidate>
                <div class="modal-header">
                    <h5 class="modal-title" id="approveModalLabel">Approuver la demande</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
                </div>
                <div class="modal-body">
                    <label for="approveComment" class="form-label fw-bold">Commentaire d'approbation <span class="text-muted fw-normal">(optionnel)</span></label>
                    <textarea id="approveComment" class="form-control" rows="4" maxlength="1000" aria-describedby="approveCommentHelp"></textarea>
                    <div id="approveCommentHelp" class="form-text">Si vide, le commentaire par défaut « Demande approuvée par la Directrice » sera enregistré.</div>
                    <div id="approveServerError" class="alert alert-danger mt-3 d-none" role="alert"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Annuler</button>
                    <button type="submit" class="btn btn-success" id="approveSubmit">
                        <span class="spinner-border spinner-border-sm d-none me-1" role="status" aria-hidden="true" id="approveSpinner"></span>
                        Confirmer l'approbation
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
const approveModalEl = document.getElementById('approveModal');
const approveModal = bootstrap.Modal.getOrCreateInstance(approveModalEl);
const approveForm = document.getElementById('approveForm');
const approveComment = document.getElementById('approveComment');
const approveSubmit = document.getElementById('approveSubmit');
const approveSpinner = document.getElementById('approveSpinner');
const approveServerError = document.getElementById('approveServerError');
let approveTargetId = null;
let approveSubmitting = false;

function setApproveBusy(busy) {
    approveSubmitting = busy;
    approveSubmit.disabled = busy;
    approveComment.disabled = busy;
    approveSpinner.classList.toggle('d-none', !busy);
}

function approveRequest(id) {
    approveTargetId = id;
    approveComment.value = '';
    approveServerError.classList.add('d-none');
    setApproveBusy(false);
    approveModal.show();
    approveModalEl.addEventListener('shown.bs.modal', () => approveComment.focus(), { once: true });
}

approveForm.addEventListener('submit', function (event) {
    event.preventDefault();
    if (approveSubmitting) return;

    const comment = approveComment.value.trim();
    approveServerError.classList.add('d-none');
    setApproveBusy(true);

    fetch(`/dg/demandes/${approveTargetId}`, {
        method: 'PUT',
        headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
        },
        body: JSON.stringify({
            statut: 'approuvee',
            commentaire_admin: comment || 'Demande approuvée par la Directrice'
        })
    })
    .then(response => response.json().catch(() => ({})).then(data => ({ ok: response.ok, data })))
    .then(({ ok, data }) => {
        if (ok && data.success) {
            location.reload();
            return;
        }
        approveServerError.textContent = data.message || 'L\'approbation n\'a pas pu être enregistrée.';
        approveServerError.classList.remove('d-none');
        setApproveBusy(false);
    })
    .catch(() => {
        approveServerError.textContent = 'Erreur de connexion. Veuillez réessayer.';
        approveServerError.classList.remove('d-none');
        setApproveBusy(false);
    });
});

const MIN_REJECT_LENGTH = 10;
const rejectModalEl = document.getElementById('rejectModal');
const rejectModal = bootstrap.Modal.getOrCreateInstance(rejectModalEl);
const rejectForm = document.getElementById('rejectForm');
const rejectReason = document.getElementById('rejectReason');
const rejectSubmit = document.getElementById('rejectSubmit');
const rejectSpinner = document.getElementById('rejectSpinner');
const rejectServerError = document.getElementById('rejectServerError');
let rejectTargetId = null;
let rejectSubmitting = false;

function setRejectBusy(busy) {
    rejectSubmitting = busy;
    rejectSubmit.disabled = busy;
    rejectReason.disabled = busy;
    rejectSpinner.classList.toggle('d-none', !busy);
}

let complementTargetId = null;
function complementRequest(id) {
    complementTargetId = id;
    const reason = document.getElementById('complementReason');
    reason.value = '';
    reason.classList.remove('is-invalid');
    document.getElementById('complementServerError').classList.add('d-none');
    new bootstrap.Modal(document.getElementById('complementModal')).show();
}

document.getElementById('complementForm').addEventListener('submit', function (event) {
    event.preventDefault();
    const reason = document.getElementById('complementReason');
    const serverError = document.getElementById('complementServerError');
    if (reason.value.trim().length < 10) {
        reason.classList.add('is-invalid');
        reason.focus();
        return;
    }
    reason.classList.remove('is-invalid');
    fetch(`/dg/demandes/${complementTargetId}`, {
        method: 'PUT',
        headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
        },
        body: JSON.stringify({ statut: 'document_attente', public_comment: reason.value.trim() })
    })
    .then(response => response.json().catch(() => ({})).then(data => ({ ok: response.ok, data })))
    .then(({ ok, data }) => {
        if (ok && data.success) { location.reload(); return; }
        serverError.textContent = data.message || "La demande de compléments n'a pas pu être enregistrée.";
        serverError.classList.remove('d-none');
    })
    .catch(() => {
        serverError.textContent = 'Erreur de connexion. Veuillez réessayer.';
        serverError.classList.remove('d-none');
    });
});

function rejectRequest(id) {
    rejectTargetId = id;
    rejectReason.value = '';
    rejectReason.classList.remove('is-invalid');
    rejectServerError.classList.add('d-none');
    setRejectBusy(false);
    rejectModal.show();
    rejectModalEl.addEventListener('shown.bs.modal', () => rejectReason.focus(), { once: true });
}

rejectForm.addEventListener('submit', function (event) {
    event.preventDefault();
    if (rejectSubmitting) return;

    const reason = rejectReason.value.trim();
    if (reason.length < MIN_REJECT_LENGTH) {
        rejectReason.classList.add('is-invalid');
        rejectReason.focus();
        return;
    }
    rejectReason.classList.remove('is-invalid');
    rejectServerError.classList.add('d-none');
    setRejectBusy(true);

    fetch(`/dg/demandes/${rejectTargetId}`, {
        method: 'PUT',
        headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
        },
        body: JSON.stringify({ statut: 'rejetee', public_comment: reason })
    })
    .then(response => response.json().catch(() => ({})).then(data => ({ ok: response.ok, data })))
    .then(({ ok, data }) => {
        if (ok && data.success) {
            location.reload();
            return;
        }
        rejectServerError.textContent = data.message || 'Le rejet n\'a pas pu être enregistré.';
        rejectServerError.classList.remove('d-none');
        setRejectBusy(false);
    })
    .catch(() => {
        rejectServerError.textContent = 'Erreur de connexion. Veuillez réessayer.';
        rejectServerError.classList.remove('d-none');
        setRejectBusy(false);
    });
});

const cancelModalEl = document.getElementById('cancelModal');
const cancelModal = bootstrap.Modal.getOrCreateInstance(cancelModalEl);
const cancelForm = document.getElementById('cancelForm');
const cancelReason = document.getElementById('cancelReason');
const cancelSubmit = document.getElementById('cancelSubmit');
const cancelSpinner = document.getElementById('cancelSpinner');
const cancelServerError = document.getElementById('cancelServerError');
let cancelTargetId = null;
let cancelSubmitting = false;

function setCancelBusy(busy) {
    cancelSubmitting = busy;
    cancelSubmit.disabled = busy;
    cancelReason.disabled = busy;
    cancelSpinner.classList.toggle('d-none', !busy);
}

function cancelRequest(id) {
    cancelTargetId = id;
    cancelReason.value = '';
    cancelReason.classList.remove('is-invalid');
    cancelServerError.classList.add('d-none');
    cancelModal.show();
}

cancelForm.addEventListener('submit', function (event) {
    event.preventDefault();
    if (cancelSubmitting) return;

    const reason = cancelReason.value.trim();
    if (reason.length < MIN_REJECT_LENGTH) {
        cancelReason.classList.add('is-invalid');
        cancelReason.focus();
        return;
    }
    cancelReason.classList.remove('is-invalid');
    cancelServerError.classList.add('d-none');
    setCancelBusy(true);

    fetch(`/dg/demandes/${cancelTargetId}`, {
        method: 'PUT',
        headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
        },
        body: JSON.stringify({ statut: 'annulee', public_comment: reason })
    })
    .then(response => response.json().catch(() => ({})).then(data => ({ ok: response.ok, data })))
    .then(({ ok, data }) => {
        if (ok && data.success) {
            location.reload();
            return;
        }
        cancelServerError.textContent = data.message || "L'annulation n'a pas pu être enregistrée.";
        cancelServerError.classList.remove('d-none');
        setCancelBusy(false);
    })
    .catch(() => {
        cancelServerError.textContent = 'Erreur de connexion. Veuillez réessayer.';
        cancelServerError.classList.remove('d-none');
        setCancelBusy(false);
    });
});

document.querySelectorAll('form.doc-form').forEach(form => {
    form.addEventListener('submit', () => {
        const button = form.querySelector('button[type="submit"]');
        button.disabled = true;
        button.querySelector('.spinner-border').classList.remove('d-none');
    });
});
</script>
@endsection







































