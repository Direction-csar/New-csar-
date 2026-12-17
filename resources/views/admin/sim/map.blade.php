@extends('layouts.sim')

@section('title', 'SIM — Carte des marchés')

@section('content')
<div class="row g-3">
    <div class="col-lg-4 col-xl-3">
        <div class="sim-card sim-card-pad sim-filters" style="max-height: calc(100vh - 170px); display:flex; flex-direction:column;">
            <div class="d-flex justify-content-between align-items-start mb-2">
                <div><div class="kicker" style="font-size:.62rem;letter-spacing:.1em;text-transform:uppercase;color:var(--sim-700);font-weight:800">Réseau national</div>
                    <h2 class="h5 fw-bold mb-0" style="color:var(--sim-900)">Marchés</h2>
                    <small class="text-muted"><span id="mCount">{{ $markets->count() }}</span> marchés · {{ $regions->count() }} régions</small></div>
                <span class="sim-week" style="font-size:.9rem" id="mBadge">{{ $markets->count() }}</span>
            </div>
            <label>Rechercher</label>
            <input type="search" id="fSearch" class="form-control mb-2" placeholder="Nom, région, commune…">
            <label>Région</label>
            <select id="fRegion" class="form-select mb-2"><option value="">Toutes les régions</option>@foreach($regions as $r)<option>{{ $r }}</option>@endforeach</select>
            <label>Jour du marché</label>
            <select id="fDay" class="form-select mb-2"><option value="">Tous les jours</option>@foreach(['Lundi','Mardi','Mercredi','Jeudi','Vendredi','Samedi','Dimanche'] as $d)<option>{{ $d }}</option>@endforeach</select>
            <div id="mList" style="overflow-y:auto; flex:1; margin: 0 -.4rem; padding: 0 .4rem;"></div>
        </div>
    </div>
    <div class="col-lg-8 col-xl-9">
        <div class="sim-card" style="overflow:hidden"><div id="simMap" style="height: calc(100vh - 170px); min-height: 460px;"></div></div>
    </div>
</div>
@endsection

@push('styles')
<style>
    .m-item { display:flex; gap:.6rem; align-items:flex-start; padding:.55rem .35rem; border-bottom:1px solid var(--sim-border); cursor:pointer; border-radius:8px; }
    .m-item:hover { background: var(--sim-50); }
    .m-dot { width:10px; height:10px; border-radius:50%; margin-top:.35rem; flex-shrink:0; }
    .m-item b { display:block; font-size:.86rem; }
    .m-item small { color: var(--sim-muted); }
    .m-tag { margin-left:auto; font-size:.62rem; font-weight:800; color:var(--sim-muted); letter-spacing:.05em; white-space:nowrap; }
</style>
@endpush

@push('scripts')
<script>
    const markets = @json($markets);
    const dayColors = { Lundi: '#0ea5e9', Mardi: '#8b5cf6', Mercredi: '#14b8a6', Jeudi: '#d97706', Vendredi: '#dc2626', Samedi: '#ec4899', Dimanche: '#15803d' };
    const colorOf = m => dayColors[m.day] || '#64748b';
    const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

    const map = L.map('simMap').setView([14.5, -14.5], 7);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 18, attribution: '&copy; OpenStreetMap' }).addTo(map);
    const layer = L.layerGroup().addTo(map);
    const markerById = {};

    function popup(m) {
        const prices = (m.prices || []).map(p => `<tr><td>${esc(p.product)}</td><td class="text-end"><b>${p.price}</b> F</td></tr>`).join('');
        return `<div style="min-width:190px"><b>${esc(m.name)}</b><br><small>${esc(m.region)}${m.commune ? ' · ' + esc(m.commune) : ''}${m.day ? ' · ' + esc(m.day) : ''}</small>`
            + (prices ? `<table class="table table-sm mt-2 mb-0" style="font-size:.76rem">${prices}</table>` : '<div class="text-muted mt-2" style="font-size:.76rem">Aucun prix validé</div>') + '</div>';
    }

    markets.forEach(m => {
        if (m.lat === null || m.lng === null) return;
        markerById[m.id] = L.circleMarker([m.lat, m.lng], { radius: 8, color: '#fff', weight: 2, fillColor: colorOf(m), fillOpacity: .95 }).bindPopup(popup(m));
    });

    function render() {
        const q = document.getElementById('fSearch').value.trim().toLowerCase();
        const region = document.getElementById('fRegion').value;
        const day = document.getElementById('fDay').value;
        const list = markets.filter(m => (!region || m.region === region) && (!day || m.day === day)
            && (!q || [m.name, m.region, m.commune, m.department].some(v => (v || '').toLowerCase().includes(q))));

        layer.clearLayers();
        const pts = [];
        list.forEach(m => { const mk = markerById[m.id]; if (mk) { layer.addLayer(mk); pts.push(mk.getLatLng()); } });
        if (pts.length) map.fitBounds(L.latLngBounds(pts).pad(.2), { maxZoom: 10 });

        document.getElementById('mCount').textContent = list.length;
        document.getElementById('mBadge').textContent = list.length;
        document.getElementById('mList').innerHTML = list.map(m => `<div class="m-item" data-id="${m.id}"><span class="m-dot" style="background:${colorOf(m)}"></span>
            <div><b>${esc(m.name)}</b><small>${esc(m.department || m.region)} · ${esc(m.commune || m.name)}</small></div><span class="m-tag">${esc((m.type || '').slice(0, 3).toUpperCase())}</span></div>`).join('')
            || '<div class="text-muted small p-2">Aucun marché ne correspond.</div>';
    }

    document.getElementById('mList').addEventListener('click', e => {
        const item = e.target.closest('.m-item'); if (!item) return;
        const mk = markerById[item.dataset.id];
        if (mk) { map.setView(mk.getLatLng(), 11); mk.openPopup(); }
    });
    ['fSearch', 'fRegion', 'fDay'].forEach(id => document.getElementById(id).addEventListener('input', render));
    render();
</script>
@endpush
