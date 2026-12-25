@extends('layouts.dg-modern')

@section('title', 'Carte Interactive - Direction Générale')
@section('page-title', 'Carte Interactive')
@section('breadcrumb', 'Direction Générale › Carte interactive')

@section('content')
<div class="dg-map-page">

    <div class="d-flex align-items-center gap-2 mb-4 flex-wrap">
        <h2 class="h5 mb-0 fw-bold" style="color:#0f2741"><i class="fas fa-map-marked-alt me-2 text-primary"></i>Carte Interactive</h2>
        <span class="text-muted small ms-auto">Visualisation géographique des entrepôts et demandes CSAR</span>
    </div>

    <!-- Statistiques -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3">
            <div class="card border-0 shadow-sm h-100"><div class="card-body d-flex align-items-center gap-3">
                <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0" style="width:48px;height:48px;background:#dcfce7;color:#16a34a"><i class="fas fa-warehouse"></i></div>
                <div><div class="fs-4 fw-bold" style="color:#0f2741">{{ $stats['total_warehouses'] }}</div><div class="small text-muted">Entrepôts actifs</div></div>
            </div></div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card border-0 shadow-sm h-100"><div class="card-body d-flex align-items-center gap-3">
                <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0" style="width:48px;height:48px;background:#dbeafe;color:#2563eb"><i class="fas fa-clipboard-list"></i></div>
                <div><div class="fs-4 fw-bold" style="color:#0f2741">{{ $stats['total_requests'] }}</div><div class="small text-muted">Total demandes</div></div>
            </div></div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card border-0 shadow-sm h-100"><div class="card-body d-flex align-items-center gap-3">
                <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0" style="width:48px;height:48px;background:#fef3c7;color:#d97706"><i class="fas fa-clock"></i></div>
                <div><div class="fs-4 fw-bold" style="color:#0f2741">{{ $stats['pending_requests'] }}</div><div class="small text-muted">En attente</div></div>
            </div></div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card border-0 shadow-sm h-100"><div class="card-body d-flex align-items-center gap-3">
                <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0" style="width:48px;height:48px;background:#dcfce7;color:#16a34a"><i class="fas fa-check-circle"></i></div>
                <div><div class="fs-4 fw-bold" style="color:#0f2741">{{ $stats['approved_requests'] }}</div><div class="small text-muted">Approuvées</div></div>
            </div></div>
        </div>
    </div>

    <!-- Statistiques des demandes par région -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white fw-bold"><i class="fas fa-chart-bar me-2 text-primary"></i>Demandes d'aide alimentaire par région</div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0 align-middle">
                    <thead class="table-light">
                        <tr><th>Région</th><th class="text-end">Total demandes</th><th class="text-end">En attente</th><th class="text-end">Approuvées</th><th class="text-end">Rejetées</th></tr>
                    </thead>
                    <tbody>
                        @forelse($demandesByRegion ?? [] as $r)
                        <tr>
                            <td class="fw-semibold">{{ $r['region'] }}</td>
                            <td class="text-end">{{ $r['total'] }}</td>
                            <td class="text-end">{{ $r['pending'] }}</td>
                            <td class="text-end">{{ $r['approved'] }}</td>
                            <td class="text-end">{{ $r['rejected'] }}</td>
                        </tr>
                        @empty
                        <tr><td colspan="5" class="text-center text-muted py-4">Aucune donnée par région pour le moment.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Contrôles de la carte -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white fw-bold"><i class="fas fa-map me-2 text-primary"></i>Contrôles de la Carte</div>
        <div class="card-body">
            <div class="d-flex flex-wrap align-items-center gap-3">
                <div class="form-check">
                    <input type="checkbox" id="show-warehouses" checked class="form-check-input">
                    <label for="show-warehouses" class="form-check-label">Afficher les entrepôts</label>
                </div>
                <div class="form-check">
                    <input type="checkbox" id="show-zones" checked class="form-check-input">
                    <label for="show-zones" class="form-check-label">Zones par région (demandes)</label>
                </div>
                <div class="form-check">
                    <input type="checkbox" id="show-requests" checked class="form-check-input">
                    <label for="show-requests" class="form-check-label">Afficher les demandes (points)</label>
                </div>
                <select id="filter-status" class="form-select form-select-sm" style="width:auto">
                    <option value="">Tous les statuts</option>
                    <option value="pending">En attente</option>
                    <option value="approved">Approuvées</option>
                    <option value="rejected">Rejetées</option>
                </select>
                <button id="refresh-map" class="btn btn-sm btn-primary">
                    <i class="fas fa-sync-alt me-1"></i> Actualiser
                </button>
            </div>
        </div>
    </div>

    <!-- Carte -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white fw-bold"><i class="fas fa-globe me-2 text-primary"></i>Carte des demandes et entrepôts — zones à forte demande</div>
        <div class="card-body">
            <div id="map" style="height: 600px; width: 100%; border-radius: 8px;"></div>
        </div>
    </div>

    <!-- Légende -->
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white fw-bold"><i class="fas fa-info-circle me-2 text-primary"></i>Légende</div>
        <div class="card-body">
            <div class="row g-4">
                <div class="col-md-3">
                    <h6 class="fw-semibold mb-2">Entrepôts</h6>
                    <div class="d-flex align-items-center gap-2 mb-1"><span class="rounded-circle" style="width:14px;height:14px;background:#22c55e;display:inline-block"></span><span class="small">Entrepôt actif</span></div>
                    <div class="d-flex align-items-center gap-2"><span class="rounded-circle" style="width:14px;height:14px;background:#ef4444;display:inline-block"></span><span class="small">Entrepôt inactif</span></div>
                </div>
                <div class="col-md-3">
                    <h6 class="fw-semibold mb-2">Demandes</h6>
                    <div class="d-flex align-items-center gap-2 mb-1"><span class="rounded-circle" style="width:14px;height:14px;background:#eab308;display:inline-block"></span><span class="small">En attente</span></div>
                    <div class="d-flex align-items-center gap-2 mb-1"><span class="rounded-circle" style="width:14px;height:14px;background:#22c55e;display:inline-block"></span><span class="small">Approuvée</span></div>
                    <div class="d-flex align-items-center gap-2"><span class="rounded-circle" style="width:14px;height:14px;background:#ef4444;display:inline-block"></span><span class="small">Rejetée</span></div>
                </div>
                <div class="col-md-3">
                    <h6 class="fw-semibold mb-2">Zones (par région)</h6>
                    <div class="d-flex align-items-center gap-2"><span class="rounded-circle" style="width:14px;height:14px;background:#3b82f6;display:inline-block"></span><span class="small">Région avec demandes</span></div>
                </div>
                <div class="col-md-3">
                    <h6 class="fw-semibold mb-2">Informations</h6>
                    <div class="d-flex align-items-center gap-2 mb-1"><i class="fas fa-info-circle text-primary"></i><span class="small">Cliquez sur un marqueur</span></div>
                    <div class="d-flex align-items-center gap-2"><i class="fas fa-expand-arrows-alt text-primary"></i><span class="small">Zoom pour les détails</span></div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script src="https://unpkg.com/leaflet@1.7.1/dist/leaflet.js"></script>
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.7.1/dist/leaflet.css" />

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Initialiser la carte
    const map = L.map('map').setView([14.6928, -17.4467], 8); // Centre sur Dakar
    
    // Ajouter la couche de tuiles
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '© OpenStreetMap contributors'
    }).addTo(map);
    
    let markers = [];
    let warehouses = [];
    let requests = [];
    let demandesByRegion = [];
    
    // Charger les données
    loadMapData();
    
    // Contrôles
    document.getElementById('show-warehouses').addEventListener('change', function() { updateMap(); });
    document.getElementById('show-zones').addEventListener('change', function() { updateMap(); });
    document.getElementById('show-requests').addEventListener('change', function() { updateMap(); });
    document.getElementById('filter-status').addEventListener('change', function() { updateMap(); });
    document.getElementById('refresh-map').addEventListener('click', function() { loadMapData(); });
    
    function loadMapData() {
        fetch('{{ route("dg.map.data") }}')
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    warehouses = data.warehouses || [];
                    requests = data.recent_requests || [];
                    demandesByRegion = data.demandes_by_region || [];
                    updateMap();
                } else {
                    console.error('Erreur lors du chargement des données:', data.error);
                }
            })
            .catch(error => console.error('Erreur:', error));
    }
    
    function updateMap() {
        markers.forEach(marker => map.removeLayer(marker));
        markers = [];
        
        // Marqueurs par région (zones à forte demande)
        if (document.getElementById('show-zones').checked && demandesByRegion.length) {
            demandesByRegion.forEach(function(r) {
                if (r.lat == null || r.lng == null) return;
                const radius = Math.min(14, 6 + (r.total || 0));
                const marker = L.circleMarker([r.lat, r.lng], {
                    color: '#2563eb',
                    fillColor: '#2563eb',
                    fillOpacity: 0.6,
                    radius: radius,
                    weight: 2
                }).addTo(map);
                marker.bindPopup(`
                    <div style="min-width:180px">
                        <h4 class="fw-semibold">${r.region}</h4>
                        <p><strong>Total demandes:</strong> ${r.total}</p>
                        <p><strong>Approuvées:</strong> ${r.approved}</p>
                        <p><strong>En attente:</strong> ${r.pending}</p>
                        <p><strong>Rejetées:</strong> ${r.rejected}</p>
                    </div>
                `);
                markers.push(marker);
            });
        }
        
        // Entrepôts
        if (document.getElementById('show-warehouses').checked) {
            warehouses.forEach(warehouse => {
                const color = warehouse.status === 'success' ? 'green' : 'red';
                const marker = L.circleMarker([warehouse.latitude, warehouse.longitude], {
                    color: color, fillColor: color, fillOpacity: 0.7, radius: 8
                }).addTo(map);
                marker.bindPopup(`
                    <div>
                        <h4 class="fw-semibold">${warehouse.name}</h4>
                        <p><strong>Région:</strong> ${warehouse.region}</p>
                        <p><strong>Adresse:</strong> ${warehouse.address || 'N/A'}</p>
                        <p><strong>Demandes:</strong> ${warehouse.requests_count}</p>
                        <p><strong>En attente:</strong> ${warehouse.pending_requests}</p>
                    </div>
                `);
                markers.push(marker);
            });
        }
        
        // Demandes (points individuels)
        if (document.getElementById('show-requests').checked) {
            const statusFilter = document.getElementById('filter-status').value;
            const filtered = statusFilter ? requests.filter(req => req.status === statusFilter) : requests;
            filtered.forEach(request => {
                if (request.latitude && request.longitude) {
                    const color = getStatusColor(request.status);
                    const marker = L.circleMarker([request.latitude, request.longitude], {
                        color: color, fillColor: color, fillOpacity: 0.6, radius: 6
                    }).addTo(map);
                    marker.bindPopup(`
                        <div>
                            <h4 class="fw-semibold">Demande #${request.id}</h4>
                            <p><strong>Type:</strong> ${request.type}</p>
                            <p><strong>Statut:</strong> ${request.status}</p>
                            <p><strong>Demandeur:</strong> ${request.user_name}</p>
                            <p><strong>Région:</strong> ${request.region || '—'}</p>
                            <p><strong>Date:</strong> ${request.created_at}</p>
                        </div>
                    `);
                    markers.push(marker);
                }
            });
        }
    }
    
    function getStatusColor(status) {
        switch(status) {
            case 'pending': return 'yellow';
            case 'approved': return 'green';
            case 'rejected': return 'red';
            default: return 'blue';
        }
    }
});
</script>
@endsection
