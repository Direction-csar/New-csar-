@extends('layouts.stock-portal')

@section('title', 'Situation nationale des stocks')
@section('page-title', 'Situation nationale des stocks')
@section('breadcrumb', 'CSAR › Direction Générale › Situation des stocks')

@section('content')
<div class="card mb-3">
    <div class="card-body d-flex justify-content-between align-items-center flex-wrap gap-2 py-3 px-3">
        <div>
            <h1 class="h4 mb-1 fw-bold"><i class="fas fa-chart-bar me-2 text-primary"></i>Situation nationale des stocks</h1>
            <p class="text-muted mb-0 small">
                Pilotage national calculé sur les mouvements vérifiés — catalogue officiel, unités réelles.
                Dernière actualisation : <strong id="maj">{{ $situation['generated_at'] }}</strong>
                <span class="badge bg-success ms-2">● en direct (20 s)</span>
            </p>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <a href="{{ route('dg.situation-stocks.export-csv') }}" class="btn btn-outline-success btn-sm"><i class="fas fa-file-excel me-1"></i>Excel</a>
            <a href="{{ route('dg.situation-stocks.export-pdf') }}" class="btn btn-outline-danger btn-sm"><i class="fas fa-file-pdf me-1"></i>PDF</a>
            <button class="btn btn-primary btn-sm" onclick="rafraichir()"><i class="fas fa-sync-alt me-1"></i>Actualiser</button>
        </div>
    </div>
</div>

<div class="kpi-grid" id="kpi-grid">
    @php $k = $situation['kpi']; @endphp
    <div class="kpi"><div class="ic ic-blue"><i class="fas fa-boxes"></i></div><div><div class="v" data-kpi="stock_total_contenants">{{ number_format($k['stock_total_contenants'], 0, ',', ' ') }}</div><div class="l">Contenants en stock (national)</div></div></div>
    <div class="kpi"><div class="ic ic-night"><i class="fas fa-warehouse"></i></div><div><div class="v" data-kpi="magasins">{{ $k['magasins'] }}</div><div class="l">Magasins actifs</div></div></div>
    <div class="kpi"><div class="ic ic-green"><i class="fas fa-box-open"></i></div><div><div class="v" data-kpi="produits_actifs">{{ $k['produits_actifs'] }}</div><div class="l">Produits en stock</div></div></div>
    <div class="kpi"><div class="ic ic-blue"><i class="fas fa-map-marked-alt"></i></div><div><div class="v" data-kpi="regions_couvertes">{{ $k['regions_couvertes'] }}</div><div class="l">Régions couvertes</div></div></div>
    <div class="kpi"><div class="ic ic-green"><i class="fas fa-arrow-circle-down"></i></div><div><div class="v" data-kpi="entrees_mois">{{ number_format($k['entrees_mois'], 0, ',', ' ') }}</div><div class="l">Entrées du mois (vérifiées)</div></div></div>
    <div class="kpi"><div class="ic ic-orange"><i class="fas fa-arrow-circle-up"></i></div><div><div class="v" data-kpi="sorties_mois">{{ number_format($k['sorties_mois'], 0, ',', ' ') }}</div><div class="l">Sorties du mois (vérifiées)</div></div></div>
    <div class="kpi"><div class="ic ic-amber"><i class="fas fa-hourglass-half"></i></div><div><div class="v" data-kpi="operations_en_attente">{{ $k['operations_en_attente'] }}</div><div class="l">Mouvements en attente</div></div></div>
    <div class="kpi"><div class="ic ic-red"><i class="fas fa-exclamation-triangle"></i></div><div><div class="v" data-kpi="alertes_critiques">{{ $k['alertes_critiques'] }}</div><div class="l">Régions en alerte critique</div></div></div>
</div>

<div class="row g-3 mb-3">
    <div class="col-lg-7">
        <div class="card"><div class="card-h"><h3><i class="fas fa-chart-line"></i> Entrées / sorties vérifiées — 30 jours</h3></div>
            <div class="card-body"><div style="position:relative;height:260px"><canvas id="chart-flux"></canvas></div></div>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="card"><div class="card-h"><h3><i class="fas fa-chart-pie"></i> Répartition par région (contenants)</h3></div>
            <div class="card-body"><div style="position:relative;height:260px"><canvas id="chart-regions"></canvas></div></div>
        </div>
    </div>
</div>

<div class="card mb-3">
    <div class="card-h">
        <h3><i class="fas fa-globe-africa"></i> Tableau national par région</h3>
        <input type="search" id="search-region" class="form-control form-control-sm" style="max-width:240px" placeholder="Rechercher une région…">
    </div>
    <div class="table-responsive">
        <table class="table csar-table align-middle" id="table-regions">
            <thead>
                <tr>
                    <th data-sort="region" style="cursor:pointer">Région <i class="fas fa-sort small text-muted"></i></th>
                    <th class="text-end" data-sort="magasins" style="cursor:pointer">Magasins <i class="fas fa-sort small text-muted"></i></th>
                    <th class="text-end" data-sort="produits" style="cursor:pointer">Produits <i class="fas fa-sort small text-muted"></i></th>
                    <th class="text-end" data-sort="contenants" style="cursor:pointer">Quantité disponible <i class="fas fa-sort small text-muted"></i></th>
                    <th class="text-end">Entrées (mois)</th>
                    <th class="text-end">Sorties (mois)</th>
                    <th>Dernier mouvement</th>
                    <th>Niveau</th>
                </tr>
            </thead>
            <tbody></tbody>
        </table>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-lg-6">
        <div class="card">
            <div class="card-h"><h3><i class="fas fa-trophy"></i> Top produits en stock</h3></div>
            <div class="table-responsive">
                <table class="table csar-table" id="table-produits">
                    <thead><tr><th>Produit</th><th class="text-end">Contenants</th><th class="text-end">Quantité</th></tr></thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card" id="bloc-attente">
            <div class="card-h"><h3><i class="fas fa-hourglass-half text-warning"></i> En attente de vérification <span class="badge bg-warning text-dark ms-2" id="mvmts-attente">0</span></h3>
                <a href="{{ route('dg.stock-operations.pending') }}" class="btn btn-sm btn-outline-primary">Traiter</a>
            </div>
            <div class="table-responsive">
                <table class="table csar-table" id="table-attente">
                    <thead><tr><th>Date</th><th>Magasin</th><th>Libellé</th><th class="text-end">Contenants</th></tr></thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="card mb-3">
    <div class="card-h">
        <h3><i class="fas fa-warehouse"></i> Détail par magasin</h3>
        <input type="search" id="search-magasin" class="form-control form-control-sm" style="max-width:240px" placeholder="Rechercher un magasin…">
    </div>
    <div class="table-responsive">
        <table class="table csar-table align-middle" id="table-magasins">
            <thead><tr><th>Magasin</th><th>Région</th><th>Produits en stock (format officiel)</th><th class="text-end">Total (kg)</th><th class="text-end">Total (L)</th><th>Dernier mouvement</th></tr></thead>
            <tbody></tbody>
        </table>
    </div>
</div>

<div class="card">
    <div class="card-h"><h3><i class="fas fa-history"></i> Derniers mouvements</h3></div>
    <div class="table-responsive">
        <table class="table csar-table" id="table-recents">
            <thead><tr><th>Date</th><th>Magasin</th><th>Type</th><th>Libellé</th><th class="text-end">Contenants</th></tr></thead>
            <tbody></tbody>
        </table>
    </div>
</div>
@endsection

@section('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
const DATA_URL = @json(route('dg.situation-stocks.data'));
const INITIAL = @json($situation);
function esc(s){const d=document.createElement('div');d.textContent=s==null?'':String(s);return d.innerHTML}
function fmt(n){return new Intl.NumberFormat('fr-FR').format(Math.round(n||0))}
let chartFlux=null, chartRegions=null, regionsData=[], sortKey='contenants', sortAsc=false;

function badgeAlerte(a){
    if(a==='critique')return '<span class="csar-badge csar-badge-danger">Critique</span>';
    if(a==='attention')return '<span class="csar-badge csar-badge-warning">Attention</span>';
    return '<span class="csar-badge csar-badge-success">Normal</span>';
}

function renderKpi(k){
    document.querySelectorAll('[data-kpi]').forEach(el=>{const key=el.dataset.kpi;el.textContent=fmt(k[key]);});
}

function renderRegions(rows){
    regionsData=rows;
    const q=(document.getElementById('search-region').value||'').toLowerCase();
    let filtered=rows.filter(r=>!q||r.region.toLowerCase().includes(q));
    filtered.sort((a,b)=>{
        let va,vb;
        if(sortKey==='region'){va=a.region;vb=b.region;return sortAsc?va.localeCompare(vb):vb.localeCompare(va);}
        if(sortKey==='magasins'){va=a.magasins;vb=b.magasins;}
        else if(sortKey==='produits'){va=a.produits_count;vb=b.produits_count;}
        else{va=a.contenants;vb=b.contenants;}
        return sortAsc?va-vb:vb-va;
    });
    document.querySelector('#table-regions tbody').innerHTML = filtered.length ? filtered.map(r=>`<tr>
        <td class="fw-semibold">${esc(r.region)}</td>
        <td class="text-end">${r.magasins}</td>
        <td class="text-end">${r.produits_count}</td>
        <td class="text-end fw-semibold">${fmt(r.contenants)} <small class="text-muted">contenants</small>${r.kg>0?`<br><small class="text-muted">${fmt(r.kg)} kg</small>`:''}${r.l>0?`<br><small class="text-muted">${fmt(r.l)} L</small>`:''}</td>
        <td class="text-end text-success">+${fmt(r.entrees)}</td>
        <td class="text-end text-danger">−${fmt(r.sorties)}</td>
        <td class="small">${esc(r.last_movement_at||'—')}</td>
        <td>${badgeAlerte(r.alerte)}</td>
    </tr>`).join('') : '<tr><td colspan="8" class="csar-table-empty"><i class="fas fa-search"></i>Aucune région ne correspond</td></tr>';
}

function renderProduits(totals){
    const rows=[...totals].sort((a,b)=>b.contenants-a.contenants).slice(0,8);
    document.querySelector('#table-produits tbody').innerHTML = rows.length ? rows.map(t=>`<tr>
        <td class="fw-semibold">${esc(t.name)}</td><td class="text-end">${fmt(t.contenants)}</td>
        <td class="text-end">${fmt(t.quantite)} ${esc(t.unit)}</td></tr>`).join('')
        : '<tr><td colspan="3" class="csar-table-empty"><i class="fas fa-box-open"></i>Aucun produit en stock</td></tr>';
}

function renderWarehouses(rows){
    const q=(document.getElementById('search-magasin').value||'').toLowerCase();
    const filtered=rows.filter(w=>!q||w.name.toLowerCase().includes(q)||(w.region||'').toLowerCase().includes(q));
    document.querySelector('#table-magasins tbody').innerHTML = filtered.length ? filtered.map(w=>`<tr>
        <td class="fw-semibold">${esc(w.name)}</td><td>${esc(w.region||'—')}</td>
        <td>${w.products.length?w.products.map(p=>`<span class="csar-badge csar-badge-info me-1">${esc(p.name)} [${p.format}${p.unit}] × ${fmt(p.contenants)}</span>`).join(''):'<span class="text-muted small">Aucun stock</span>'}</td>
        <td class="text-end">${fmt(w.total_kg)}</td><td class="text-end">${fmt(w.total_l)}</td>
        <td class="small">${esc(w.last_movement_at||'—')}</td></tr>`).join('')
        : '<tr><td colspan="6" class="csar-table-empty"><i class="fas fa-search"></i>Aucun magasin ne correspond</td></tr>';
}

function renderAttente(ops){
    document.getElementById('mvmts-attente').textContent = ops.mouvements_en_attente||0;
    const rows=(ops.derniers_en_attente||[]);
    document.querySelector('#table-attente tbody').innerHTML = rows.length ? rows.map(m=>`<tr>
        <td class="small">${esc(m.date)}</td><td>${esc(m.warehouse)}</td>
        <td class="small">${esc(m.reason||'')}</td><td class="text-end">${fmt(m.quantity)}</td></tr>`).join('')
        : '<tr><td colspan="4" class="csar-table-empty"><i class="fas fa-check-circle"></i>Aucun mouvement en attente</td></tr>';
}

function renderRecents(rows){
    document.querySelector('#table-recents tbody').innerHTML = rows.length ? rows.map(m=>`<tr>
        <td class="small">${esc(m.date)}</td><td>${esc(m.warehouse)}</td><td>${esc(m.type)}</td>
        <td class="small">${esc(m.reason||'')}</td><td class="text-end">${fmt(m.quantity)}</td></tr>`).join('')
        : '<tr><td colspan="5" class="csar-table-empty"><i class="fas fa-inbox"></i>Aucun mouvement</td></tr>';
}

function renderCharts(d){
    const fluxCtx=document.getElementById('chart-flux');
    const regCtx=document.getElementById('chart-regions');
    if(chartFlux)chartFlux.destroy();
    if(chartRegions)chartRegions.destroy();
    chartFlux=new Chart(fluxCtx,{type:'line',data:{labels:d.series.labels,datasets:[
        {label:'Entrées',data:d.series.entrees,borderColor:'#10B981',backgroundColor:'rgba(16,185,129,.12)',fill:true,tension:.3},
        {label:'Sorties',data:d.series.sorties,borderColor:'#F97316',backgroundColor:'rgba(249,115,22,.12)',fill:true,tension:.3}
    ]},options:{responsive:true,plugins:{legend:{position:'bottom'}},scales:{y:{beginAtZero:true}},maintainAspectRatio:false}});
    const colors=['#1D4ED8','#10B981','#F97316','#8B5CF6','#EC4899','#06B6D4','#F59E0B','#64748B','#DC2626','#84CC16','#0EA5E9','#A855F7','#14B8A6','#F43F5E'];
    chartRegions=new Chart(regCtx,{type:'doughnut',data:{
        labels:d.regions.map(r=>r.region),
        datasets:[{data:d.regions.map(r=>r.contenants),backgroundColor:d.regions.map((_,i)=>colors[i%colors.length])}]
    },options:{responsive:true,plugins:{legend:{position:'bottom'}},maintainAspectRatio:false}});
}

function render(d){
    document.getElementById('maj').textContent=d.generated_at;
    renderKpi(d.kpi);
    renderRegions(d.regions);
    renderProduits(d.totals);
    renderWarehouses(d.warehouses);
    renderAttente(d.operations);
    renderRecents(d.recent);
    renderCharts(d);
}
function rafraichir(){
    fetch(DATA_URL,{headers:{'Accept':'application/json'}}).then(r=>r.json()).then(render).catch(()=>{});
}
document.querySelectorAll('#table-regions th[data-sort]').forEach(th=>{
    th.addEventListener('click',()=>{
        const key=th.dataset.sort;
        if(sortKey===key)sortAsc=!sortAsc;else{sortKey=key;sortAsc=false;}
        renderRegions(regionsData);
    });
});
document.getElementById('search-region').addEventListener('input',()=>renderRegions(regionsData));
render(INITIAL);
setInterval(rafraichir,20000);
</script>
@endsection
