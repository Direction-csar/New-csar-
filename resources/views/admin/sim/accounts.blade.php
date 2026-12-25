@extends('layouts.sim')

@section('title', 'SIM — Comptes utilisateurs')

@section('content')
@include('admin.sim.partials.flash')

<div class="sim-hero">
    <div class="grow">
        <div class="kicker"><i class="fas fa-users-gear me-1"></i>Administration</div>
        <h2>Comptes utilisateurs SIM</h2>
        <p>Comptes web du module SIM : administrateurs, superviseurs et agents. Les enquêteurs mobiles se gèrent dans « Enquêteurs (mobile) ».</p>
    </div>
    <div class="sim-stats">
        <div class="sim-stat"><b>{{ $total }}</b><span>Comptes</span></div>
        <div class="sim-stat"><b>{{ $active }}</b><span>Actifs</span></div>
    </div>
    <button class="sim-btn" data-bs-toggle="modal" data-bs-target="#createModal"><i class="fas fa-user-plus"></i>Nouveau compte</button>
</div>

<div class="sim-card">
    <div class="sim-card-pad">
        <form method="GET" class="d-flex gap-2 sim-filters"><input class="form-control" style="max-width:320px" name="search" value="{{ request('search') }}" placeholder="Rechercher un compte…"><button class="sim-btn"><i class="fas fa-search"></i></button></form>
    </div>
    <div class="sim-scroll"><table class="sim-table">
        <thead><tr><th>Utilisateur</th><th>Rôle</th><th>Téléphone</th><th>Dernière connexion</th><th>Statut</th><th class="text-end">Actions</th></tr></thead>
        <tbody>
        @forelse($users as $u)
            @php $manageable = array_key_exists($u->role, $roles); @endphp
            <tr>
                <td><div class="d-flex align-items-center gap-2"><span class="sim-avatar-sm">{{ mb_strtoupper(mb_substr($u->name, 0, 2)) }}</span><div><b>{{ $u->name }}</b><div class="text-muted small">{{ $u->email }}</div></div></div></td>
                <td><span class="sim-week">{{ $roleLabels[$u->role] ?? $u->role }}</span></td>
                <td>{{ $u->phone ?: '—' }}</td>
                <td>{{ $u->last_login_at ? \Illuminate\Support\Carbon::parse($u->last_login_at)->format('d/m/Y H:i') : '—' }}</td>
                <td><span class="sim-status {{ $u->is_active ? 'ok' : 'draft' }}">{{ $u->is_active ? 'Actif' : 'Inactif' }}</span></td>
                <td class="text-end text-nowrap">
                    @if($manageable)
                        <button class="sim-ico-btn" title="Modifier" data-bs-toggle="modal" data-bs-target="#editModal" data-user="{{ json_encode(['id' => $u->id, 'name' => $u->name, 'email' => $u->email, 'phone' => $u->phone, 'role' => $u->role]) }}"><i class="fas fa-pen"></i></button>
                        <button class="sim-ico-btn" title="Mot de passe" data-bs-toggle="modal" data-bs-target="#pwdModal" data-id="{{ $u->id }}" data-name="{{ $u->name }}"><i class="fas fa-key"></i></button>
                        @if($u->id !== auth()->id())
                            <form method="POST" action="{{ route('admin.sim.accounts.toggle', $u->id) }}" class="d-inline">@csrf<button class="sim-ico-btn {{ $u->is_active ? '' : 'ok' }}" title="{{ $u->is_active ? 'Désactiver' : 'Activer' }}"><i class="fas fa-power-off"></i></button></form>
                        @endif
                    @else
                        <span class="text-muted small">Géré par l'administration</span>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="6" class="text-center text-muted py-5">Aucun compte SIM.</td></tr>
        @endforelse
        </tbody>
    </table></div>
    <div class="sim-card-pad">{{ $users->links('pagination::bootstrap-5') }}</div>
</div>

<div class="modal fade" id="createModal" tabindex="-1"><div class="modal-dialog"><form method="POST" action="{{ route('admin.sim.accounts.store') }}" class="modal-content">@csrf
    <div class="modal-header"><h5 class="modal-title">Nouveau compte SIM</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body row g-3">
        <div class="col-12"><label class="form-label">Nom complet</label><input name="name" class="form-control" required></div>
        <div class="col-md-7"><label class="form-label">Email</label><input type="email" name="email" class="form-control" required></div>
        <div class="col-md-5"><label class="form-label">Téléphone</label><input name="phone" class="form-control"></div>
        <div class="col-12"><label class="form-label">Rôle</label><select name="role" class="form-select">@foreach($roles as $k => $label)<option value="{{ $k }}">{{ $label }}</option>@endforeach</select></div>
        <div class="col-md-6"><label class="form-label">Mot de passe</label><input type="password" name="password" minlength="8" class="form-control" required></div>
        <div class="col-md-6"><label class="form-label">Confirmation</label><input type="password" name="password_confirmation" minlength="8" class="form-control" required></div>
    </div>
    <div class="modal-footer"><button type="button" class="sim-btn light" data-bs-dismiss="modal">Annuler</button><button class="sim-btn">Créer le compte</button></div>
</form></div></div>

<div class="modal fade" id="editModal" tabindex="-1"><div class="modal-dialog"><form method="POST" id="editForm" class="modal-content">@csrf @method('PUT')
    <div class="modal-header"><h5 class="modal-title">Modifier le compte</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body row g-3">
        <div class="col-12"><label class="form-label">Nom complet</label><input name="name" id="eName" class="form-control" required></div>
        <div class="col-md-7"><label class="form-label">Email</label><input type="email" name="email" id="eEmail" class="form-control" required></div>
        <div class="col-md-5"><label class="form-label">Téléphone</label><input name="phone" id="ePhone" class="form-control"></div>
        <div class="col-12"><label class="form-label">Rôle</label><select name="role" id="eRole" class="form-select">@foreach($roles as $k => $label)<option value="{{ $k }}">{{ $label }}</option>@endforeach</select></div>
    </div>
    <div class="modal-footer"><button type="button" class="sim-btn light" data-bs-dismiss="modal">Annuler</button><button class="sim-btn">Enregistrer</button></div>
</form></div></div>

<div class="modal fade" id="pwdModal" tabindex="-1"><div class="modal-dialog"><form method="POST" id="pwdForm" class="modal-content">@csrf
    <div class="modal-header"><h5 class="modal-title">Réinitialiser le mot de passe — <span id="pName"></span></h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body row g-3">
        <div class="col-md-6"><label class="form-label">Nouveau mot de passe</label><input type="password" name="password" minlength="8" class="form-control" required></div>
        <div class="col-md-6"><label class="form-label">Confirmation</label><input type="password" name="password_confirmation" minlength="8" class="form-control" required></div>
    </div>
    <div class="modal-footer"><button type="button" class="sim-btn light" data-bs-dismiss="modal">Annuler</button><button class="sim-btn">Réinitialiser</button></div>
</form></div></div>
@endsection

@push('scripts')
<script>
    const base = @json(url('/admin/sim/comptes'));
    document.getElementById('editModal').addEventListener('show.bs.modal', e => {
        const u = JSON.parse(e.relatedTarget.dataset.user);
        document.getElementById('editForm').action = `${base}/${u.id}`;
        eName.value = u.name; eEmail.value = u.email; ePhone.value = u.phone || ''; eRole.value = u.role;
    });
    document.getElementById('pwdModal').addEventListener('show.bs.modal', e => {
        document.getElementById('pwdForm').action = `${base}/${e.relatedTarget.dataset.id}/reset-password`;
        document.getElementById('pName').textContent = e.relatedTarget.dataset.name;
    });
</script>
@endpush
