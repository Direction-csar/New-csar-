@extends('layouts.admin')

@section('title', 'Traiter la Demande')
@section('page-title', 'Traiter la Demande')

@section('content')
<div class="container-fluid px-3">
    <!-- Header -->
    <div class="row mb-2">
        <div class="col-12">
            <div class="card-modern p-3">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h1 class="h4 mb-1 text-dark fw-bold">✏️ Traiter la Demande</h1>
                        <p class="text-muted mb-0 small">
                            Code de suivi: {{ $demande->tracking_code ?? 'CSAR-' . $demande->id }}
                            <span class="ms-2">{!! $demande->workflow_status_badge !!}</span>
                        </p>
                    </div>
                    <div class="d-flex gap-2">
                        <a href="{{ route('admin.demandes.show', $demande->id) }}" class="btn btn-info btn-sm">
                            <i class="fas fa-eye me-1"></i>Voir
                        </a>
                        <a href="{{ route('admin.demandes.index') }}" class="btn btn-outline-secondary btn-sm">
                            <i class="fas fa-arrow-left me-1"></i>Retour
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Workflow Progress Bar -->
    <div class="row mb-2">
        <div class="col-12">
            <div class="card-modern p-3 bg-light">
                <h6 class="fw-bold mb-3 text-center"><i class="fas fa-stream me-2 text-primary"></i>Workflow de la demande</h6>
                @php
                    $workflowSteps = [
                        'soumise' => ['label' => 'Soumise', 'icon' => 'fa-paper-plane', 'color' => 'secondary'],
                        'en_revue' => ['label' => 'En revue', 'icon' => 'fa-eye', 'color' => 'info'],
                        'document_attente' => ['label' => 'Attente doc', 'icon' => 'fa-file-alt', 'color' => 'warning'],
                        'transmise_dg' => ['label' => 'Transmise DG', 'icon' => 'fa-share-square', 'color' => 'primary'],
                        'signee' => ['label' => 'Signée', 'icon' => 'fa-signature', 'color' => 'primary'],
                        'scannee' => ['label' => 'Scannée', 'icon' => 'fa-file-pdf', 'color' => 'info'],
                        'validee_dg' => ['label' => 'Validée DG', 'icon' => 'fa-stamp', 'color' => 'success'],
                        'approuvee' => ['label' => 'Approuvée', 'icon' => 'fa-check-circle', 'color' => 'success'],
                        'en_cours_traitement' => ['label' => 'En traitement', 'icon' => 'fa-cogs', 'color' => 'info'],
                        'rejetee' => ['label' => 'Rejetée', 'icon' => 'fa-times-circle', 'color' => 'danger'],
                        'cloturee' => ['label' => 'Clôturée', 'icon' => 'fa-archive', 'color' => 'dark'],
                    ];
                    $currentWf = $demande->workflow_status ?? 'soumise';
                    $wfKeys = array_keys($workflowSteps);
                    // Étapes réellement franchies, reconstruites depuis
                    // l'historique — pas depuis la position dans la liste.
                    $reachedSteps = ['soumise' => true];
                    foreach (($demande->workflow_history ?? []) as $historyEntry) {
                        $toStatus = $historyEntry['to_status'] ?? null;
                        if ($toStatus && isset($workflowSteps[$toStatus])) {
                            $reachedSteps[$toStatus] = true;
                        }
                    }
                    $reachedSteps[$currentWf] = true;
                @endphp
                <div class="d-flex justify-content-between align-items-center position-relative" style="gap: 4px;">
                    @foreach($workflowSteps as $key => $step)
                        @php
                            $stepIndex = array_search($key, $wfKeys);
                            $isReached = isset($reachedSteps[$key]);
                            $isCurrent = $key === $currentWf;
                        @endphp
                        <div class="text-center flex-fill" style="position: relative; z-index: 2;">
                            <div class="mx-auto d-flex align-items-center justify-content-center rounded-circle mb-1"
                                 style="width: 36px; height: 36px; font-size: 0.75rem;
                                 background: {{ $isReached ? 'linear-gradient(135deg, var(--bs-' . $step['color'] . '), var(--bs-' . $step['color'] . '-dark, var(--bs-' . $step['color'] . ')))' : '#e2e8f0' }};
                                 color: {{ $isReached ? '#fff' : '#94a3b8' }};
                                 box-shadow: {{ $isCurrent ? '0 0 0 4px rgba(59,130,246,0.2)' : 'none' }};
                                 transition: all 0.3s ease;">
                                <i class="fas {{ $step['icon'] }}"></i>
                            </div>
                            <div class="small fw-bold {{ $isCurrent ? 'text-primary' : ($isReached ? 'text-' . $step['color'] : 'text-muted') }}" style="font-size: 0.65rem;">
                                {{ $step['label'] }}
                            </div>
                        </div>
                        @if(!$loop->last)
                        <div class="flex-fill align-self-start" style="height: 3px; background: {{ isset($reachedSteps[$wfKeys[$stepIndex + 1]]) ? 'linear-gradient(90deg, var(--bs-' . $workflowSteps[$wfKeys[$stepIndex]]['color'] . '), var(--bs-' . $workflowSteps[$wfKeys[$stepIndex + 1]]['color'] . '))' : '#e2e8f0' }}; margin-top: 16px; border-radius: 2px;"></div>
                        @endif
                    @endforeach
                </div>
                <div class="text-center mt-2">
                    <span class="badge bg-primary">Statut actuel : {{ $workflowSteps[$currentWf]['label'] ?? ucfirst($currentWf) }}</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Informations de la demande -->
    <div class="row mb-2">
        <div class="col-12">
            <div class="card-modern p-3">
                <h6 class="fw-bold mb-3">📋 Informations de la Demande</h6>
                <div class="row">
                    <div class="col-md-6">
                        <p><strong>Demandeur:</strong> {{ $demande->full_name }}</p>
                        <p><strong>Email:</strong> {{ $demande->email }}</p>
                        <p><strong>Téléphone:</strong> {{ $demande->phone }}</p>
                        <p><strong>Région:</strong> {{ $demande->region ?: '—' }}</p>
                        @if($demande->latitude && $demande->longitude)
                        <p><strong>Position GPS:</strong>
                            {{ number_format((float) $demande->latitude, 6) }}, {{ number_format((float) $demande->longitude, 6) }}
                            <a href="https://www.openstreetmap.org/?mlat={{ (float) $demande->latitude }}&mlon={{ (float) $demande->longitude }}#map=16/{{ (float) $demande->latitude }}/{{ (float) $demande->longitude }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-primary ms-1">
                                <i class="fas fa-map-location-dot"></i> Voir sur la carte
                            </a>
                        </p>
                        @endif
                    </div>
                    <div class="col-md-6">
                        <p><strong>Type:</strong> {{ ucfirst($demande->type) }}</p>
                        <p><strong>Date de demande:</strong> {{ optional($demande->request_date)->format('d/m/Y') ?? \Carbon\Carbon::parse($demande->created_at)->format('d/m/Y') }}</p>
                        <p><strong>Statut actuel:</strong>
                            <span class="badge bg-{{ $demande->status === 'approved' ? 'success' : ($demande->status === 'rejected' ? 'danger' : ($demande->status === 'completed' ? 'info' : 'warning')) }}">
                                {{ ucfirst($demande->status) }}
                            </span>
                        </p>
                        @if($demande->address)
                        <p><strong>Adresse:</strong> {{ $demande->address }}</p>
                        @endif
                    </div>
                </div>
                @if($demande->depot_mode || $demande->demandeur_type || $demande->departement || $demande->commune || $demande->letter_path || $demande->attachments)
                <div class="row mt-2 pt-2 border-top">
                    <div class="col-md-6">
                        @if($demande->depot_mode)
                        <p><strong>Mode de dépôt:</strong> {{ $demande->depot_mode === 'lettre' ? 'Lettre téléversée' : 'Formulaire en ligne' }}</p>
                        @endif
                        @if($demande->demandeur_type)
                        <p><strong>Type de demandeur:</strong> {{ config('demande.demandeur_types')[$demande->demandeur_type] ?? $demande->demandeur_type }}</p>
                        @endif
                        @if($demande->structure_name)
                        <p><strong>Structure:</strong> {{ $demande->structure_name }}</p>
                        @endif
                        @if($demande->event_date || $demande->event_location || $demande->event_participants)
                        <p><strong>Événement:</strong>
                            {{ optional($demande->event_date)->format('d/m/Y') }}
                            {{ $demande->event_location ? '— '.$demande->event_location : '' }}
                            {{ $demande->event_participants ? '— '.$demande->event_participants.' pers.' : '' }}
                        </p>
                        @endif
                        @if($demande->cni)
                        <p><strong>CNI:</strong> <span class="text-muted">{{ $demande->cni }}</span> <span class="badge bg-secondary">confidentiel</span></p>
                        @endif
                        @if($demande->ninea)
                        <p><strong>NINEA / identifiant:</strong> {{ $demande->ninea }}</p>
                        @endif
                    </div>
                    <div class="col-md-6">
                        @if($demande->departement)
                        <p><strong>Département:</strong> {{ $demande->departement }}</p>
                        @endif
                        @if($demande->commune)
                        <p><strong>Commune:</strong> {{ $demande->commune }}</p>
                        @endif
                        @if($demande->letter_path)
                        <p><strong>Lettre déposée:</strong>
                            <a href="{{ route('admin.demandes.lettre', $demande->id) }}" class="btn btn-sm btn-outline-primary">
                                <i class="fas fa-file-arrow-down"></i> Télécharger la lettre
                            </a>
                        </p>
                        @endif
                        @if($demande->attachments)
                        <p><strong>Pièces justificatives:</strong>
                            @foreach($demande->attachments as $i => $att)
                            <a href="{{ route('admin.demandes.piece', [$demande->id, $i]) }}" class="btn btn-sm btn-outline-secondary me-1">
                                <i class="fas fa-paperclip"></i> Pièce {{ $i + 1 }}
                            </a>
                            @endforeach
                        </p>
                        @endif
                    </div>
                </div>
                @endif
                @if($demande->description)
                <div class="mt-3">
                    <p><strong>Description:</strong></p>
                    <div class="bg-light p-3 rounded">
                        {{ $demande->description }}
                    </div>
                </div>
                @endif
            </div>
        </div>
    </div>

    <div class="row mb-2">
        <div class="col-lg-8 mx-auto">
            <!-- Actions de traitement : circuit simple -->
            <div class="card-modern p-3 mb-2">
                <h6 class="fw-bold mb-3"><i class="fas fa-bolt me-2 text-primary"></i>Actions de traitement</h6>

                @php
                    $wf = $demande->workflow_status ?? 'soumise';
                    $transitions = $allowedTransitions ?? [];
                    $isFinal = in_array($wf, ['approuvee', 'rejetee', 'annulee', 'cloturee', 'en_cours_traitement'], true);
                    $isAtDg = in_array($wf, ['transmise_dg', 'signee', 'scannee', 'validee_dg'], true);
                @endphp

                @if($isFinal)
                    <div class="alert alert-secondary small mb-0">
                        <i class="fas fa-lock me-1"></i>
                        Ce dossier est au statut <b>{{ $demande->workflow_status_label }}</b> — le traitement administratif est terminé.
                    </div>
                @elseif($isAtDg)
                    <div class="alert alert-info small mb-0">
                        <i class="fas fa-user-tie me-1"></i>
                        Ce dossier est <b>entre les mains du Directeur général</b>. C'est lui qui décide désormais (approbation, rejet ou annulation) depuis son portail.
                    </div>
                @else
                    <div class="d-flex flex-wrap gap-2 mb-3">
                        @if(in_array('en_revue', $transitions, true))
                        <form method="POST" action="{{ route('admin.demandes.workflow', $demande->id) }}" class="d-inline">
                            @csrf
                            <input type="hidden" name="workflow_status" value="en_revue">
                            <button type="submit" class="btn btn-info text-white">
                                <i class="fas fa-eye me-1"></i>Passer en examen
                            </button>
                        </form>
                        @endif

                        @if(in_array('transmise_dg', $transitions, true))
                        <form method="POST" action="{{ route('admin.demandes.workflow', $demande->id) }}" class="d-inline"
                              onsubmit="return confirm('Transmettre ce dossier au Directeur général pour décision ?')">
                            @csrf
                            <input type="hidden" name="workflow_status" value="transmise_dg">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-share-square me-1"></i>Transmettre au DG
                            </button>
                        </form>
                        @endif

                        @if(in_array('document_attente', $transitions, true))
                        <button type="button" class="btn btn-warning" onclick="toggleActionPanel('panelComplement')">
                            <i class="fas fa-file-circle-plus me-1"></i>Demander des compléments
                        </button>
                        @endif

                        @if(in_array('rejetee', $transitions, true))
                        <button type="button" class="btn btn-danger" onclick="toggleActionPanel('panelRejet')">
                            <i class="fas fa-times me-1"></i>Rejeter la demande
                        </button>
                        @endif
                    </div>

                    @if(in_array('document_attente', $transitions, true))
                    <div id="panelComplement" class="border rounded p-3 mb-2 bg-warning-subtle" style="display:none">
                        <form method="POST" action="{{ route('admin.demandes.workflow', $demande->id) }}">
                            @csrf
                            <input type="hidden" name="workflow_status" value="document_attente">
                            <label class="form-label small fw-bold">Pièces ou informations demandées au demandeur <span class="text-danger">*</span></label>
                            <textarea name="public_comment" class="form-control form-control-sm" rows="2" minlength="10" maxlength="2000" required
                                placeholder="Ex. Merci de fournir une copie de votre CNI et un justificatif de domicile."></textarea>
                            <small class="text-muted d-block mb-2">Visible par le demandeur dans son suivi.</small>
                            <button type="submit" class="btn btn-warning btn-sm"><i class="fas fa-paper-plane me-1"></i>Envoyer la demande de compléments</button>
                        </form>
                    </div>
                    @endif

                    @if(in_array('rejetee', $transitions, true))
                    <div id="panelRejet" class="border rounded p-3 mb-2 bg-danger-subtle" style="display:none">
                        <form method="POST" action="{{ route('admin.demandes.workflow', $demande->id) }}"
                              onsubmit="return confirm('Confirmer le rejet de cette demande ?')">
                            @csrf
                            <input type="hidden" name="workflow_status" value="rejetee">
                            <label class="form-label small fw-bold">Motif du rejet <span class="text-danger">*</span></label>
                            <textarea name="public_comment" class="form-control form-control-sm" rows="2" minlength="10" maxlength="2000" required
                                placeholder="Ex. La demande ne relève pas des compétences du CSAR."></textarea>
                            <small class="text-muted d-block mb-2">Visible par le demandeur dans son suivi.</small>
                            <button type="submit" class="btn btn-danger btn-sm"><i class="fas fa-times me-1"></i>Confirmer le rejet</button>
                        </form>
                    </div>
                    @endif

                    <script>
                    function toggleActionPanel(id) {
                        document.querySelectorAll('#panelComplement, #panelRejet').forEach(function (p) {
                            if (p.id === id) {
                                p.style.display = p.style.display === 'none' ? 'block' : 'none';
                            } else {
                                p.style.display = 'none';
                            }
                        });
                    }
                    </script>
                @endif
            </div>

            <!-- Observation interne et assignation -->
            <div class="card-modern p-3 mb-2">
                <h6 class="fw-bold mb-3"><i class="fas fa-sticky-note me-2 text-secondary"></i>Suivi interne</h6>
                <form action="{{ route('admin.demandes.update', $demande->id) }}" method="POST">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="status" value="{{ $demande->status }}">

                    @if ($errors->any())
                        <div class="alert alert-danger">
                            <ul class="mb-0">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <div class="mb-3">
                        <label for="assigned_to" class="form-label small fw-bold">Assigner à</label>
                        <select class="form-select form-select-sm" id="assigned_to" name="assigned_to">
                            <option value="">Non assigné</option>
                            @foreach($users as $user)
                                <option value="{{ $user->id }}" {{ $demande->assigned_to == $user->id ? 'selected' : '' }}>
                                    {{ $user->name }} ({{ $user->role }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-3">
                        <label for="admin_comment" class="form-label small fw-bold">Observation interne (jamais visible par le demandeur)</label>
                        <textarea class="form-control form-control-sm" id="admin_comment" name="admin_comment" rows="3"
                                  placeholder="Note interne sur le dossier...">{{ $demande->admin_comment ?? '' }}</textarea>
                    </div>

                    <button type="submit" class="btn btn-primary btn-sm">
                        <i class="fas fa-save me-1"></i>Enregistrer le suivi interne
                    </button>
                </form>
            </div>

            <!-- Documents enregistrés (consultation) -->
            @if($demande->dg_signature_file || $demande->scan_file)
            <div class="card-modern p-3">
                <h6 class="fw-bold mb-3"><i class="fas fa-folder-open me-2 text-warning"></i>Documents enregistrés</h6>
                @if($demande->dg_signature_file)
                <div class="d-flex justify-content-between align-items-center mb-2 p-2 bg-light rounded">
                    <div class="small"><i class="fas fa-signature text-primary me-1"></i>Document signé</div>
                    <a href="{{ route('admin.demandes.document', [$demande->id, 'signature']) }}" target="_blank" class="btn btn-sm btn-outline-primary"><i class="fas fa-eye"></i></a>
                </div>
                @endif
                @if($demande->scan_file)
                <div class="d-flex justify-content-between align-items-center p-2 bg-light rounded">
                    <div class="small"><i class="fas fa-file-pdf text-info me-1"></i>Scan</div>
                    <a href="{{ route('admin.demandes.document', [$demande->id, 'scan']) }}" target="_blank" class="btn btn-sm btn-outline-info"><i class="fas fa-eye"></i></a>
                </div>
                @endif
            </div>
            @endif
        </div>
    </div>
</div>
@endsection
