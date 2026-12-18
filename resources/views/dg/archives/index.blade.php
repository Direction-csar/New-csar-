@extends('layouts.dg-modern')

@section('title', 'Archives transversales')
@section('page-title', 'Archives de toutes les directions')

@section('content')
<div class="container-fluid">

    {{-- Statistiques globales --}}
    <div class="row mb-3">
        <div class="col-md-4">
            <div class="card-modern p-3 text-center">
                <div class="text-muted small">Documents archivés</div>
                <div class="h3 fw-bold text-primary mb-0">{{ number_format($stats['total']) }}</div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card-modern p-3 text-center">
                <div class="text-muted small">Archivés en {{ now()->year }}</div>
                <div class="h3 fw-bold text-success mb-0">{{ number_format($stats['this_year']) }}</div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card-modern p-3 text-center">
                <div class="text-muted small">Volume total</div>
                <div class="h3 fw-bold text-info mb-0">{{ number_format($stats['size'] / 1048576, 1) }} Mo</div>
            </div>
        </div>
    </div>

    {{-- Répartition par direction --}}
    <div class="card-modern p-3 mb-3">
        <div class="d-flex flex-wrap gap-2 align-items-center">
            <span class="text-muted small me-2"><i class="fas fa-chart-pie"></i> Répartition :</span>
            @foreach($directions as $dir)
                <a href="{{ route('dg.archives.index', array_merge(request()->except('direction', 'page'), ['direction' => $dir])) }}"
                   class="badge rounded-pill text-decoration-none {{ request('direction') === $dir ? 'bg-primary' : 'bg-light text-dark border' }}">
                    {{ $dir }} <span class="fw-bold">{{ $stats['by_direction'][$dir] ?? 0 }}</span>
                </a>
            @endforeach
            @if(request('direction'))
                <a href="{{ route('dg.archives.index', request()->except('direction', 'page')) }}" class="badge bg-danger text-decoration-none">✕ Toutes directions</a>
            @endif
        </div>
    </div>

    {{-- Filtres --}}
    <div class="card-modern p-3 mb-3">
        <form method="GET" action="{{ route('dg.archives.index') }}" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label small mb-1">Recherche globale</label>
                <input type="text" name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Titre, référence, description…">
            </div>
            <div class="col-md-2">
                <label class="form-label small mb-1">Direction</label>
                <select name="direction" class="form-select form-select-sm">
                    <option value="">Toutes</option>
                    @foreach($directions as $dir)
                        <option value="{{ $dir }}" {{ request('direction') === $dir ? 'selected' : '' }}>{{ $dir }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small mb-1">Dossier</label>
                <select name="folder_id" class="form-select form-select-sm">
                    <option value="">Tous</option>
                    @foreach($folders as $folder)
                        <option value="{{ $folder->id }}" {{ (string) request('folder_id') === (string) $folder->id ? 'selected' : '' }}>
                            {{ $folder->direction }} — {{ $folder->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-1">
                <label class="form-label small mb-1">Année</label>
                <select name="annee" class="form-select form-select-sm">
                    <option value="">Toutes</option>
                    @foreach($annees as $annee)
                        <option value="{{ $annee }}" {{ (string) request('annee') === (string) $annee ? 'selected' : '' }}>{{ $annee }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-1">
                <label class="form-label small mb-1">Du</label>
                <input type="date" name="date_from" value="{{ request('date_from') }}" class="form-control form-control-sm">
            </div>
            <div class="col-md-1">
                <label class="form-label small mb-1">Au</label>
                <input type="date" name="date_to" value="{{ request('date_to') }}" class="form-control form-control-sm">
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-primary btn-sm w-100"><i class="fas fa-search"></i> Filtrer</button>
            </div>
        </form>
    </div>

    {{-- Résultats --}}
    <div class="card-modern p-3">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Référence</th>
                        <th>Titre</th>
                        <th>Direction</th>
                        <th>Dossier</th>
                        <th>Année</th>
                        <th>Type</th>
                        <th>Taille</th>
                        <th>Archivé par</th>
                        <th>Date</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($archives as $archive)
                        <tr>
                            <td class="small text-muted">{{ $archive->reference }}</td>
                            <td>
                                <a href="{{ route('dg.archives.show', $archive) }}" class="fw-semibold text-decoration-none">
                                    {{ Str::limit($archive->title, 45) }}
                                </a>
                            </td>
                            <td><span class="badge bg-secondary">{{ $archive->direction }}</span></td>
                            <td class="small">{{ $archive->folder->name ?? '—' }}</td>
                            <td>{{ $archive->annee }}</td>
                            <td class="small text-muted">{{ strtoupper(pathinfo($archive->file_name, PATHINFO_EXTENSION)) }}</td>
                            <td class="small">{{ number_format($archive->file_size / 1024, 0) }} Ko</td>
                            <td class="small">{{ $archive->creator->name ?? '—' }}</td>
                            <td class="small">{{ $archive->created_at->format('d/m/Y') }}</td>
                            <td class="text-end">
                                <a href="{{ route('dg.archives.show', $archive) }}" class="btn btn-sm btn-outline-primary" title="Consulter">
                                    <i class="fas fa-eye"></i>
                                </a>
                                <a href="{{ route('dg.archives.download', $archive) }}" class="btn btn-sm btn-outline-success" title="Télécharger">
                                    <i class="fas fa-download"></i>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="10" class="text-center text-muted py-4">Aucun document trouvé.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-3">{{ $archives->links() }}</div>
    </div>
</div>
@endsection
