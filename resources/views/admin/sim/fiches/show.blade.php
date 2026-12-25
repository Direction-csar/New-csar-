@extends('layouts.sim')

@section('title', 'SIM — Fiche #' . $fiche->id)

@section('content')
@include('admin.sim.partials.flash')

<div class="sim-hero">
    <div class="grow">
        <div class="kicker">{{ \App\Models\SimFiche::SURVEY_TYPES[$fiche->survey_type] ?? $fiche->survey_type }}</div>
        <h2>{{ $fiche->market?->name ?? 'Marché non renseigné' }} <span class="sim-week ms-2">{{ $fiche->week_label }}</span></h2>
        <p>
            Collectée le <b>{{ $fiche->collected_on->format('d/m/Y') }}</b> par <b>{{ $fiche->collector?->name ?? $fiche->creator?->name ?? '—' }}</b>
            @if($fiche->market?->department) · {{ $fiche->market->department->name }}, {{ $fiche->market->department->region?->name }}@endif
        </p>
    </div>
    <div><span class="sim-status {{ $fiche->status_class }}" style="font-size:.8rem">{{ $fiche->status_label }}</span></div>
</div>

@if($fiche->status === 'rejected' && $fiche->rejection_reason)
    <div class="alert alert-danger"><b>Fiche rejetée</b>@if($fiche->reviewer) par {{ $fiche->reviewer->name }}@endif : {{ $fiche->rejection_reason }}</div>
@endif
@if($fiche->observations)
    <div class="sim-card sim-card-pad mb-3"><small class="text-muted text-uppercase fw-bold">Observations</small><div>{{ $fiche->observations }}</div></div>
@endif

<div class="d-flex flex-wrap gap-2 mb-3">
    <a class="sim-btn light" href="{{ route('admin.sim.fiches.index') }}"><i class="fas fa-arrow-left"></i>Retour</a>
    @unless($fiche->isLocked())<a class="sim-btn light" href="{{ route('admin.sim.fiches.edit', $fiche) }}"><i class="fas fa-pen"></i>Modifier</a>@endunless

    @foreach([
        ['submit', 'Soumettre à validation', 'fa-paper-plane', '', ['draft', 'rejected']],
        ['validate', 'Valider', 'fa-circle-check', '', ['submitted']],
        ['reopen', 'Rouvrir', 'fa-rotate-left', 'light', ['validated', 'rejected', 'submitted']],
    ] as [$action, $label, $icon, $class, $from])
        @if(in_array($fiche->status, $from, true))
            <form method="POST" action="{{ route('admin.sim.fiches.status', $fiche) }}">@csrf<input type="hidden" name="action" value="{{ $action }}">
                <button class="sim-btn {{ $class }}"><i class="fas {{ $icon }}"></i>{{ $label }}</button></form>
        @endif
    @endforeach
    @if($fiche->status === 'submitted')
        <button class="sim-btn danger" data-bs-toggle="modal" data-bs-target="#rejectModal"><i class="fas fa-ban"></i>Rejeter</button>
    @endif
    @unless($fiche->isLocked())
        <form method="POST" action="{{ route('admin.sim.fiches.destroy', $fiche) }}" onsubmit="return confirm('Supprimer définitivement cette fiche et ses relevés ?')" class="ms-auto">@csrf @method('DELETE')
            <button class="sim-btn danger"><i class="fas fa-trash"></i>Supprimer</button></form>
    @endunless
</div>

<div class="sim-card">
    <div class="sim-card-pad"><h3 class="h6 fw-bold mb-0">Relevés ({{ $fiche->releves->count() }})</h3></div>
    <div class="sim-scroll"><table class="sim-table">
        <thead><tr><th>Produit</th><th>Provenance</th><th class="num">Quantité</th><th class="num">Producteur</th><th class="num">Détail</th><th class="num">Demi-gros</th><th class="num">Gros</th></tr></thead>
        <tbody>
        @forelse($fiche->releves as $r)
            <tr>
                <td><b>{{ $r->product?->name ?? '—' }}</b> <small class="text-muted">({{ $r->product?->unit ?: 'kg' }})</small></td>
                <td>{{ $r->provenance ?: '—' }}</td>
                <td class="num">{{ $r->quantity_collected !== null ? number_format($r->quantity_collected, 2, ',', ' ') : '—' }}</td>
                <td class="num">{{ $r->price > 0 ? number_format($r->price, 2, ',', ' ') : '—' }}</td>
                <td class="num">{{ $r->retail_price !== null ? number_format($r->retail_price, 2, ',', ' ') : '—' }}</td>
                <td class="num">{{ $r->semi_wholesale_price !== null ? number_format($r->semi_wholesale_price, 2, ',', ' ') : '—' }}</td>
                <td class="num">{{ $r->wholesale_price !== null ? number_format($r->wholesale_price, 2, ',', ' ') : '—' }}</td>
            </tr>
        @empty
            <tr><td colspan="7" class="text-center text-muted py-4">Cette fiche ne contient aucun relevé.</td></tr>
        @endforelse
        </tbody>
    </table></div>
</div>

<div class="modal fade" id="rejectModal" tabindex="-1"><div class="modal-dialog"><form method="POST" action="{{ route('admin.sim.fiches.status', $fiche) }}" class="modal-content">@csrf
    <input type="hidden" name="action" value="reject">
    <div class="modal-header"><h5 class="modal-title">Rejeter la fiche</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body"><label class="form-label fw-semibold">Motif du rejet (obligatoire)</label><textarea name="rejection_reason" rows="3" class="form-control" required></textarea></div>
    <div class="modal-footer"><button type="button" class="sim-btn light" data-bs-dismiss="modal">Annuler</button><button class="sim-btn danger">Rejeter</button></div>
</form></div></div>
@endsection
