@extends('layouts.stock-portal')

@section('title', 'Historique - Gestion du contrôle')
@section('page-title', 'Historique des opérations')
@section('breadcrumb', 'CSAR › Gestion du contrôle › Historique')

@section('content')
<div class="csar-card">
    <form method="GET" class="row g-2 mb-3 align-items-end">
        <div class="col-md-3"><label class="form-label small">Action</label>
            <input type="text" name="action" class="form-control form-control-sm" placeholder="verify, create, reject…" value="{{ $filters['action'] ?? '' }}">
        </div>
        <div class="col-md-2"><label class="form-label small">Du</label>
            <input type="date" name="from" class="form-control form-control-sm" value="{{ $filters['from'] ?? '' }}">
        </div>
        <div class="col-md-2"><label class="form-label small">Au</label>
            <input type="date" name="to" class="form-control form-control-sm" value="{{ $filters['to'] ?? '' }}">
        </div>
        <div class="col-md-3">
            <button type="submit" class="btn btn-sm btn-primary"><i class="fas fa-filter"></i> Filtrer</button>
            <a href="{{ route('controle.historique.index') }}" class="btn btn-sm btn-outline-secondary">Réinitialiser</a>
        </div>
    </form>

    <div class="table-responsive">
        <table class="table csar-table align-middle">
            <thead><tr><th>Date</th><th>Acteur</th><th>Rôle</th><th>Action</th><th>Description</th></tr></thead>
            <tbody>
            @forelse($audits as $audit)
            <tr>
                <td class="small text-nowrap">{{ $audit->created_at?->format('d/m/Y H:i:s') }}</td>
                <td>{{ $audit->user?->name ?? 'Système' }}</td>
                <td><span class="csar-badge csar-badge-muted">{{ $audit->user?->role ?? '—' }}</span></td>
                <td class="small"><code>{{ $audit->action }}</code></td>
                <td class="small">{{ \Illuminate\Support\Str::limit($audit->description, 100) }}</td>
            </tr>
            @empty
            <tr><td colspan="5" class="csar-table-empty"><i class="fas fa-history"></i>Aucun événement dans le journal</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-3">{{ $audits->links() }}</div>
</div>
@endsection
