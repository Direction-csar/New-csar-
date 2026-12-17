@extends('layouts.sim')

@section('title', 'SIM — Affectation marchés / enquêteurs')

@section('content')
@include('admin.sim.partials.flash')

<div class="sim-hero">
    <div class="grow">
        <div class="kicker">Affectations · CSAR</div>
        <h2>Marchés &amp; enquêteurs</h2>
        <p>Reliez chaque enquêteur mobile aux marchés qu'il doit collecter.</p>
    </div>
    <div class="sim-stats">
        <div class="sim-stat"><b>{{ $stats['collectors'] }}</b><span>Enquêteurs</span></div>
        <div class="sim-stat"><b>{{ $stats['markets'] }}</b><span>Marchés</span></div>
        <div class="sim-stat"><b>{{ $stats['regions'] }}</b><span>Régions</span></div>
        <div class="sim-stat"><b>{{ $stats['orphans'] }}</b><span>Sans enquêteur</span></div>
    </div>
</div>

@if($collectors->isEmpty())
    <div class="sim-card sim-card-pad text-center text-muted py-5">Aucun enquêteur. <a href="{{ route('admin.sim.collectors') }}">Créez un enquêteur mobile</a> pour commencer les affectations.</div>
@else
<div class="row g-3">
    <div class="col-lg-4">
        <div class="sim-card sim-card-pad">
            <div class="d-flex justify-content-between align-items-center mb-2"><div><b class="fs-6">Enquêteurs</b><div class="text-muted small">{{ $collectors->where('status', 'active')->count() }} actifs</div></div>
                <a class="sim-ico-btn" title="Nouvel enquêteur" href="{{ route('admin.sim.collectors') }}"><i class="fas fa-plus"></i></a></div>
            <input type="search" id="collSearch" class="form-control form-control-sm mb-2" placeholder="Nom, téléphone…">
            <div id="collList">
            @foreach($collectors as $c)
                <a href="{{ route('admin.sim.affectations', ['collector' => $c->id]) }}" data-q="{{ mb_strtolower($c->name . ' ' . $c->phone) }}" class="coll-item {{ $selected && $selected->id === $c->id ? 'on' : '' }}">
                    <span class="sim-avatar-sm">{{ mb_strtoupper(mb_substr($c->name, 0, 2)) }}</span>
                    <span class="flex-grow-1"><b>{{ $c->name }}</b><small>{{ $c->phone }}</small></span>
                    <span class="cnt">{{ count($c->assigned_zones ?? []) }}</span>
                </a>
            @endforeach
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <form method="POST" action="{{ route('admin.sim.affectations.save', $selected) }}" class="sim-card" style="overflow:hidden">
            @csrf
            <div style="background:linear-gradient(120deg,var(--sim-800),var(--sim-700)); color:#fff; padding:1rem 1.25rem" class="d-flex flex-wrap align-items-center gap-3">
                <span class="sim-avatar-sm" style="width:46px;height:46px;font-size:.9rem;background:rgba(255,255,255,.18);color:#fff">{{ mb_strtoupper(mb_substr($selected->name, 0, 2)) }}</span>
                <div class="flex-grow-1"><b class="fs-5">{{ $selected->name }}</b><div style="font-size:.8rem;opacity:.85">{{ $selected->phone }} · {{ $selected->email }}</div></div>
                <div class="text-center px-3"><b class="fs-4" id="selCount">{{ count($selectedIds) }}</b><div style="font-size:.62rem;letter-spacing:.08em">SÉLECTIONNÉ(S)</div></div>
                <button class="sim-btn gold"><i class="fas fa-floppy-disk"></i>Enregistrer</button>
            </div>

            <div class="sim-card-pad">
                <div class="row g-2 mb-3 sim-filters">
                    <div class="col-md-5"><input type="search" id="mSearch" class="form-control" placeholder="Filtrer un marché…"></div>
                    <div class="col-md-3"><select id="mRegion" class="form-select"><option value="">Toutes les régions</option>@foreach($markets->pluck('department.region.name')->filter()->unique()->sort() as $r)<option>{{ $r }}</option>@endforeach</select></div>
                    <div class="col-md-4 d-flex gap-2"><button type="button" class="sim-btn light sm" id="selVisible"><i class="fas fa-check-double"></i>Visibles</button><button type="button" class="sim-btn light sm" id="selNone"><i class="fas fa-xmark"></i>Tout ôter</button></div>
                </div>
                <div class="text-muted small mb-2"><span id="mShown">{{ $markets->count() }}</span> marché(s) affiché(s)</div>

                <div id="mGrid" style="max-height:52vh; overflow-y:auto; padding-right:.4rem">
                @foreach($markets->groupBy(fn ($m) => $m->department?->region?->name ?? 'Sans région') as $region => $list)
                    <div class="reg" data-region="{{ $region }}">
                        <div class="reg-h"><span>{{ mb_strtoupper($region) }}</span><span class="sim-week">{{ $list->count() }}</span></div>
                        <div class="row g-2 mb-3">
                        @foreach($list as $m)
                            <div class="col-md-6 mk" data-name="{{ mb_strtolower($m->name . ' ' . $m->commune) }}">
                                <label class="mk-card">
                                    <input type="checkbox" name="markets[]" value="{{ $m->id }}" @checked(in_array($m->id, $selectedIds, true))>
                                    <span><b>{{ $m->name }}</b><small>{{ $m->market_type }}{{ $m->market_day ? ' · ' . $m->market_day : '' }}</small></span>
                                </label>
                            </div>
                        @endforeach
                        </div>
                    </div>
                @endforeach
                </div>
            </div>
            <div class="sim-card-pad d-flex justify-content-between align-items-center flex-wrap gap-2" style="border-top:1px solid var(--sim-border); background:var(--sim-50)">
                <small class="text-muted"><i class="fas fa-mobile-screen me-1"></i>Les marchés cochés apparaissent sur le mobile de l'enquêteur.</small>
                <button class="sim-btn gold"><i class="fas fa-floppy-disk"></i>Enregistrer l'affectation</button>
            </div>
        </form>
    </div>
</div>
@endif
@endsection

@push('styles')
<style>
    .coll-item { display:flex; align-items:center; gap:.65rem; padding:.55rem .6rem; border-radius:12px; text-decoration:none; color:inherit; margin-bottom:4px; }
    .coll-item small { display:block; color:var(--sim-muted); font-size:.72rem; }
    .coll-item:hover { background:var(--sim-50); }
    .coll-item.on { background:var(--sim-800); color:#fff; } .coll-item.on small { color:rgba(255,255,255,.75); }
    .coll-item .cnt { background:var(--sim-100); color:var(--sim-800); border-radius:999px; min-width:24px; text-align:center; font-size:.72rem; font-weight:800; padding:.1rem .4rem; }
    .coll-item.on .cnt { background:var(--sim-yellow); color:var(--sim-900); }
    .reg-h { display:flex; justify-content:space-between; font-size:.72rem; font-weight:800; letter-spacing:.06em; color:var(--sim-800); margin:.4rem 0 .4rem; }
    .mk-card { display:flex; align-items:center; gap:.65rem; border:1.5px solid var(--sim-border); border-radius:12px; padding:.6rem .8rem; cursor:pointer; margin:0; height:100%; }
    .mk-card small { display:block; color:var(--sim-muted); font-size:.72rem; }
    .mk-card:has(input:checked) { border-color: var(--sim-600); background: var(--sim-50); }
    .mk-card input { width:18px; height:18px; accent-color: var(--sim-700); }
</style>
@endpush

@push('scripts')
<script>
    const boxes = () => [...document.querySelectorAll('#mGrid input[type=checkbox]')];
    const count = () => { document.getElementById('selCount').textContent = boxes().filter(b => b.checked).length; };
    function filterMarkets() {
        const q = document.getElementById('mSearch').value.trim().toLowerCase();
        const region = document.getElementById('mRegion').value;
        let shown = 0;
        document.querySelectorAll('#mGrid .reg').forEach(reg => {
            let any = false;
            reg.querySelectorAll('.mk').forEach(mk => {
                const ok = (!q || mk.dataset.name.includes(q)) && (!region || reg.dataset.region === region);
                mk.style.display = ok ? '' : 'none'; if (ok) { any = true; shown++; }
            });
            reg.style.display = any ? '' : 'none';
        });
        document.getElementById('mShown').textContent = shown;
    }
    ['mSearch', 'mRegion'].forEach(id => document.getElementById(id)?.addEventListener('input', filterMarkets));
    document.getElementById('selVisible')?.addEventListener('click', () => { boxes().forEach(b => { if (b.closest('.mk').style.display !== 'none') b.checked = true; }); count(); });
    document.getElementById('selNone')?.addEventListener('click', () => { boxes().forEach(b => b.checked = false); count(); });
    document.getElementById('mGrid')?.addEventListener('change', count);
    document.getElementById('collSearch')?.addEventListener('input', e => {
        const q = e.target.value.trim().toLowerCase();
        document.querySelectorAll('#collList .coll-item').forEach(el => el.style.display = !q || el.dataset.q.includes(q) ? '' : 'none');
    });
</script>
@endpush
