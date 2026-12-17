@extends('layouts.sim')

@section('title', 'SIM — Paramétrage')

@section('content')
@include('admin.sim.partials.flash')

<div class="sim-hero">
    <div class="grow">
        <div class="kicker"><i class="fas fa-gears me-1"></i>Administration</div>
        <h2>Paramétrage du SIM</h2>
        <p>Référentiels géographiques, catalogue de produits et suivi du réseau de collecte.</p>
    </div>
</div>

<div class="row g-3 mb-4">
    @foreach($cards as $c)
        <div class="col-md-6 col-xl-4">
            <a href="{{ route($c['route']) }}" class="sim-card sim-card-pad d-flex gap-3 align-items-center text-decoration-none h-100" style="color:inherit">
                <span class="sim-avatar-sm" style="width:46px;height:46px;border-radius:14px;font-size:1.05rem"><i class="fas {{ $c['icon'] }}"></i></span>
                <div class="flex-grow-1"><b>{{ $c['title'] }}</b><div class="text-muted" style="font-size:.8rem">{{ $c['text'] }}</div></div>
                @if($c['count'] !== null)<span class="sim-week" style="font-size:.9rem">{{ $c['count'] }}</span>@endif
            </a>
        </div>
    @endforeach
</div>

<div class="sim-card sim-card-pad">
    <h3 class="h6 fw-bold mb-1">Produits phares du tableau de bord</h3>
    <small class="text-muted d-block mb-3">Repérés automatiquement dans le catalogue à partir des mots-clés de <code>config/sim.php</code> (<code>flagship_keywords</code>).</small>
    <div class="d-flex flex-wrap gap-2">
        @forelse($flagship as $p)<span class="sim-tab active" style="cursor:default">{{ $p->name }}</span>@empty<span class="text-muted">Aucun produit repéré.</span>@endforelse
    </div>
</div>
@endsection
