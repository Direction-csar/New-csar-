@extends('layouts.dg-modern')

@section('title', 'Archive — ' . $archive->reference)
@section('page-title', 'Consultation archive')

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-lg-8">
            <div class="card-modern p-4 mb-3">
                <div class="d-flex justify-content-between align-items-start mb-3">
                    <div>
                        <h1 class="h5 fw-bold mb-1">{{ $archive->title }}</h1>
                        <div class="text-muted small">{{ $archive->reference }}</div>
                    </div>
                    <span class="badge bg-secondary fs-6">{{ $archive->direction }}</span>
                </div>

                @if($archive->description)
                    <p class="text-muted">{{ $archive->description }}</p>
                @endif

                <table class="table table-sm table-borderless mb-0">
                    <tr><td class="text-muted" style="width:180px">Dossier</td><td>{{ $archive->folder->name ?? '—' }}</td></tr>
                    <tr><td class="text-muted">Année</td><td>{{ $archive->annee }}</td></tr>
                    <tr><td class="text-muted">Fichier</td><td>{{ $archive->file_name }}</td></tr>
                    <tr><td class="text-muted">Type</td><td>{{ $archive->mime_type }}</td></tr>
                    <tr><td class="text-muted">Taille</td><td>{{ number_format($archive->file_size / 1024, 1) }} Ko</td></tr>
                    @if($archive->page_count)
                        <tr><td class="text-muted">Pages</td><td>{{ $archive->page_count }}</td></tr>
                    @endif
                    <tr><td class="text-muted">Archivé par</td><td>{{ $archive->creator->name ?? '—' }}</td></tr>
                    <tr><td class="text-muted">Date d'archivage</td><td>{{ $archive->created_at->format('d/m/Y à H:i') }}</td></tr>
                </table>

                <div class="mt-3 d-flex gap-2">
                    <a href="{{ route('dg.archives.download', $archive) }}" class="btn btn-success btn-sm">
                        <i class="fas fa-download"></i> Télécharger
                    </a>
                    <a href="{{ route('dg.archives.index') }}" class="btn btn-outline-secondary btn-sm">
                        <i class="fas fa-arrow-left"></i> Retour aux archives
                    </a>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card-modern p-3">
                <h2 class="h6 fw-bold mb-3"><i class="fas fa-history text-primary"></i> Historique de consultation</h2>
                @php $logs = $archive->accessLogs->sortByDesc('created_at')->take(30); @endphp
                @forelse($logs as $log)
                    <div class="d-flex justify-content-between border-bottom py-2 small">
                        <div>
                            <b>{{ $log->user->name ?? 'Utilisateur supprimé' }}</b>
                            <span class="text-muted">
                                @if($log->action === 'view') a consulté
                                @elseif($log->action === 'download') a téléchargé
                                @elseif($log->action === 'print') a imprimé
                                @else {{ $log->action }}
                                @endif
                            </span>
                        </div>
                        <span class="text-muted">{{ $log->created_at->format('d/m/y H:i') }}</span>
                    </div>
                @empty
                    <p class="text-muted small mb-0">Aucune consultation enregistrée.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
