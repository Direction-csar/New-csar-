@extends('layouts.sim')

@section('title', 'SIM — API REST')

@section('content')
<div class="sim-hero">
    <div class="grow">
        <div class="kicker"><i class="fas fa-plug me-1"></i>Mobile ↔ Web CSAR</div>
        <h2>API REST</h2>
        <p>Routes JSON de l'application mobile des enquêteurs. Authentification par jeton Bearer.</p>
    </div>
    <div class="sim-stats">
        <div class="sim-stat"><b>{{ $total }}</b><span>Routes</span></div>
        <div class="sim-stat"><b>{{ $total - $public }}</b><span>Protégées</span></div>
        <div class="sim-stat"><b>{{ $public }}</b><span>Publiques</span></div>
    </div>
</div>

<div class="row g-3 mb-3">
    @foreach([['1', 'Connexion', 'POST /mobile/v1/login → jeton + marchés affectés à l\'enquêteur'], ['2', 'Catalogue', 'GET /mobile/v1/products et /markets → produits et marchés'], ['3', 'Collecte', 'POST /mobile/v1/collections → envoi des prix vers le web'], ['4', 'Validation', 'Visible dans Fiches de collecte, à valider par l\'administration SIM']] as [$n, $t, $d])
        <div class="col-md-6 col-xl-3"><div class="sim-card sim-card-pad h-100" style="border-left:4px solid var(--sim-yellow)">
            <span class="sim-week">{{ $n }}</span> <b class="ms-1">{{ $t }}</b>
            <div class="text-muted mt-1" style="font-size:.8rem">{{ $d }}</div>
        </div></div>
    @endforeach
</div>

<div class="sim-card sim-card-pad mb-3">
    <small class="text-muted text-uppercase fw-bold">URL de base</small>
    <div><code style="font-size:.95rem">{{ $baseUrl }}/mobile/v1</code></div>
    <small class="text-muted">En-têtes : <code>Accept: application/json</code> · <code>Authorization: Bearer &lt;jeton&gt;</code> pour les routes protégées.</small>
</div>

@foreach($groups as $name => $routes)
    <div class="sim-card mb-3">
        <div class="sim-card-pad d-flex align-items-center gap-3">
            <span class="sim-avatar-sm" style="width:40px;height:40px;border-radius:12px"><i class="fas {{ $groupInfo[$name]['icon'] ?? 'fa-circle' }}"></i></span>
            <div class="flex-grow-1"><b>{{ $name }}</b><div class="text-muted" style="font-size:.8rem">{{ $groupInfo[$name]['text'] ?? '' }}</div></div>
            <span class="sim-week">{{ count($routes) }}</span>
        </div>
        <div class="sim-scroll"><table class="sim-table">
            <thead><tr><th style="width:90px">Méthode</th><th>Route</th><th style="width:110px">Accès</th></tr></thead>
            <tbody>
            @foreach($routes as $r)
                <tr>
                    <td><span class="sim-status {{ $r['method'] === 'GET' ? 'ok' : 'pending' }}">{{ $r['method'] }}</span></td>
                    <td><code>{{ $r['uri'] }}</code></td>
                    <td>@if($r['public'])<span class="sim-status draft">Public</span>@else<span class="sim-status ok">Protégé</span>@endif</td>
                </tr>
            @endforeach
            </tbody>
        </table></div>
    </div>
@endforeach
@endsection
