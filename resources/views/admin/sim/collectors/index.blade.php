@extends('layouts.sim')

@section('title', 'SIM — Enquêteurs')

@section('content')
@include('admin.sim.partials.flash')

@php $marketById = $markets->keyBy('id'); @endphp

<div class="sim-hero">
    <div class="grow">
        <div class="kicker"><i class="fas fa-mobile-screen me-1"></i>Paramétrage · Mobile</div>
        <h2>Enquêteurs</h2>
        <p>Comptes <b>mobile uniquement</b> — connexion à l'application avec l'email et le mot de passe.</p>
    </div>
    <div class="sim-stats">
        <div class="sim-stat"><b>{{ $stats['total'] }}</b><span>Total</span></div>
        <div class="sim-stat"><b>{{ $stats['active'] }}</b><span>Actifs</span></div>
    </div>
    <div class="d-flex gap-2">
        <button class="sim-btn" data-bs-toggle="modal" data-bs-target="#modalCreate"><i class="fas fa-user-plus"></i>Nouvel enquêteur</button>
        <a class="sim-btn light" href="{{ route('admin.sim.affectations') }}"><i class="fas fa-link"></i>Affectations</a>
    </div>
</div>

<div class="sim-card">
    <div class="sim-card-pad">
        <form method="GET" class="d-flex gap-2 flex-wrap sim-filters">
            <input class="form-control" style="max-width:300px" name="search" value="{{ request('search') }}" placeholder="Rechercher un enquêteur…">
            <select name="status" class="form-select" style="max-width:180px"><option value="">Tous statuts</option>@foreach(['active' => 'Actif', 'inactive' => 'Inactif', 'suspended' => 'Suspendu'] as $k => $l)<option value="{{ $k }}" @selected(request('status') === $k)>{{ $l }}</option>@endforeach</select>
            <button class="sim-btn"><i class="fas fa-search"></i></button>
        </form>
    </div>
    <div class="sim-scroll"><table class="sim-table">
        <thead><tr><th>Enquêteur</th><th>Région</th><th>Marchés</th><th>Login mobile</th><th>Statut</th><th class="text-end">Actions</th></tr></thead>
        <tbody>
        @forelse($collectors as $c)
            @php
                $zoneModels = collect($c->assigned_zones ?? [])->map(fn ($id) => $marketById[(int) $id] ?? null)->filter();
                $region = $zoneModels->map(fn ($m) => $m->department?->region?->name)->filter()->first();
                $statusMap = ['active' => ['Actif', 'ok'], 'inactive' => ['Inactif', 'draft'], 'suspended' => ['Suspendu', 'ko']];
                [$stLabel, $stClass] = $statusMap[$c->status] ?? [$c->status, 'draft'];
            @endphp
            <tr>
                <td><div class="d-flex align-items-center gap-2"><span class="sim-avatar-sm">{{ mb_strtoupper(mb_substr($c->name, 0, 2)) }}</span><div><b>{{ $c->name }}</b><div class="text-muted small">{{ $c->phone }}</div></div></div></td>
                <td>{{ $region ?? '—' }}</td>
                <td><span class="sim-week">{{ $zoneModels->count() }} marché(s)</span></td>
                <td><b>{{ $c->email }}</b><div class="text-muted small"><i class="fas fa-store me-1"></i>{{ $zoneModels->pluck('name')->take(3)->implode(', ') ?: 'Aucun marché affecté' }}{{ $zoneModels->count() > 3 ? '…' : '' }}</div></td>
                <td><span class="sim-status {{ $stClass }}">{{ $stLabel }}</span></td>
                <td class="text-end text-nowrap">
                    <button class="sim-ico-btn" title="Modifier" data-bs-toggle="modal" data-bs-target="#modalEdit" data-collector="{{ json_encode(['id' => $c->id, 'name' => $c->name, 'email' => $c->email, 'phone' => $c->phone, 'status' => $c->status, 'markets' => $zoneModels->pluck('id')->values()]) }}"><i class="fas fa-pen"></i></button>
                    <button class="sim-ico-btn" title="Mot de passe" data-bs-toggle="modal" data-bs-target="#modalPwd" data-id="{{ $c->id }}" data-name="{{ $c->name }}"><i class="fas fa-key"></i></button>
                    <form method="POST" action="{{ route('admin.sim.collectors.toggle', $c->id) }}" class="d-inline">@csrf<button class="sim-ico-btn {{ $c->status === 'active' ? '' : 'ok' }}" title="{{ $c->status === 'active' ? 'Désactiver' : 'Activer' }}"><i class="fas fa-power-off"></i></button></form>
                    <a class="sim-ico-btn" title="Affectations" href="{{ route('admin.sim.affectations', ['collector' => $c->id]) }}"><i class="fas fa-link"></i></a>
                    <form method="POST" action="{{ route('admin.sim.collectors.destroy', $c->id) }}" class="d-inline" onsubmit="return confirm('Supprimer l\'enquêteur {{ addslashes($c->name) }} ?')">@csrf @method('DELETE')<button class="sim-ico-btn del" title="Supprimer"><i class="fas fa-trash"></i></button></form>
                </td>
            </tr>
        @empty
            <tr><td colspan="6" class="text-center text-muted py-5">Aucun enquêteur. Créez le premier compte mobile.</td></tr>
        @endforelse
        </tbody>
    </table></div>
    <div class="sim-card-pad">{{ $collectors->links('pagination::bootstrap-5') }}</div>
</div>

@php
    $marketOptions = fn ($name) => '<select name="' . $name . '[]" class="form-select" multiple size="6">' . $markets->map(fn ($m) => '<option value="' . $m->id . '">' . e($m->name) . ($m->department?->region ? ' — ' . e($m->department->region->name) : '') . '</option>')->implode('') . '</select>';
@endphp

<div class="modal fade" id="modalCreate" tabindex="-1"><div class="modal-dialog"><form action="{{ route('admin.sim.collectors.store') }}" method="POST" class="modal-content">@csrf
    <div class="modal-header"><h5 class="modal-title">Nouvel enquêteur mobile</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body row g-3">
        <div class="col-12"><label class="form-label">Nom complet</label><input name="name" class="form-control" required value="{{ old('name') }}"></div>
        <div class="col-md-7"><label class="form-label">Email</label><input type="email" name="email" class="form-control" required value="{{ old('email') }}"></div>
        <div class="col-md-5"><label class="form-label">Téléphone</label><input name="phone" class="form-control" required value="{{ old('phone') }}"></div>
        <div class="col-md-6"><label class="form-label">Mot de passe</label><input type="password" name="password" minlength="6" class="form-control" required></div>
        <div class="col-md-6"><label class="form-label">Confirmation</label><input type="password" name="password_confirmation" class="form-control" required></div>
        <div class="col-12"><label class="form-label">Statut</label><select name="status" class="form-select"><option value="active">Actif</option><option value="inactive">Inactif</option></select></div>
        <div class="col-12"><label class="form-label">Marchés affectés</label>{!! $marketOptions('assigned_markets') !!}<div class="form-text">Ctrl/Cmd + clic pour en choisir plusieurs. Modifiable ensuite dans « Affectation marchés ».</div></div>
    </div>
    <div class="modal-footer"><button type="button" class="sim-btn light" data-bs-dismiss="modal">Annuler</button><button class="sim-btn">Créer</button></div>
</form></div></div>

<div class="modal fade" id="modalEdit" tabindex="-1"><div class="modal-dialog"><form method="POST" id="editForm" class="modal-content">@csrf @method('PUT')
    <div class="modal-header"><h5 class="modal-title">Modifier l'enquêteur</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body row g-3">
        <div class="col-12"><label class="form-label">Nom complet</label><input name="name" id="cName" class="form-control" required></div>
        <div class="col-md-7"><label class="form-label">Email</label><input type="email" name="email" id="cEmail" class="form-control" required></div>
        <div class="col-md-5"><label class="form-label">Téléphone</label><input name="phone" id="cPhone" class="form-control" required></div>
        <div class="col-12"><label class="form-label">Statut</label><select name="status" id="cStatus" class="form-select"><option value="active">Actif</option><option value="inactive">Inactif</option><option value="suspended">Suspendu</option></select></div>
        <div class="col-12"><label class="form-label">Marchés affectés</label>{!! str_replace('<select ', '<select id="cMarkets" ', $marketOptions('assigned_markets')) !!}</div>
    </div>
    <div class="modal-footer"><button type="button" class="sim-btn light" data-bs-dismiss="modal">Annuler</button><button class="sim-btn">Enregistrer</button></div>
</form></div></div>

<div class="modal fade" id="modalPwd" tabindex="-1"><div class="modal-dialog"><form method="POST" id="pwdForm" class="modal-content">@csrf
    <div class="modal-header"><h5 class="modal-title">Mot de passe — <span id="pName"></span></h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body row g-3">
        <div class="col-md-6"><label class="form-label">Nouveau mot de passe</label><input type="password" name="password" minlength="6" class="form-control" required></div>
        <div class="col-md-6"><label class="form-label">Confirmation</label><input type="password" name="password_confirmation" minlength="6" class="form-control" required></div>
        <div class="col-12 text-muted small">Les sessions mobiles ouvertes de cet enquêteur seront déconnectées.</div>
    </div>
    <div class="modal-footer"><button type="button" class="sim-btn light" data-bs-dismiss="modal">Annuler</button><button class="sim-btn">Réinitialiser</button></div>
</form></div></div>
@endsection

@push('scripts')
<script>
    const base = @json(url('/admin/sim/collectors'));
    document.getElementById('modalEdit').addEventListener('show.bs.modal', e => {
        const c = JSON.parse(e.relatedTarget.dataset.collector);
        document.getElementById('editForm').action = `${base}/${c.id}`;
        cName.value = c.name; cEmail.value = c.email; cPhone.value = c.phone; cStatus.value = c.status;
        [...cMarkets.options].forEach(o => o.selected = c.markets.includes(Number(o.value)));
    });
    document.getElementById('modalPwd').addEventListener('show.bs.modal', e => {
        document.getElementById('pwdForm').action = `${base}/${e.relatedTarget.dataset.id}/reset-password`;
        document.getElementById('pName').textContent = e.relatedTarget.dataset.name;
    });
</script>
@endpush
