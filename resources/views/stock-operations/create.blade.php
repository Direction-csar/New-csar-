@extends('layouts.stock-portal')

@section('title', 'Nouvelle instruction de stock - CSAR')
@section('page-title', 'Nouvelle instruction de stock')

@section('content')
<div class="card border-0 shadow-sm" style="max-width: 760px;">
    <div class="card-header bg-white fw-bold"><i class="fas fa-plus me-2 text-primary"></i>Instruction DG → DTL</div>
    <div class="card-body">
        <form method="POST" action="{{ route('dg.stock-operations.store') }}">
            @csrf
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">Type d'opération *</label>
                    <select name="type" id="opType" class="form-select" required>
                        <option value="entry">Entrée de stock</option>
                        <option value="exit">Sortie de stock</option>
                        <option value="transfer">Transfert entre magasins</option>
                        <option value="inventory">Inventaire physique</option>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Magasin *</label>
                    <select name="warehouse_id" class="form-select" required>
                        <option value="">— Choisir —</option>
                        @foreach($warehouses as $w)
                        <option value="{{ $w->id }}">{{ $w->name }}{{ $w->region ? ' ('.$w->region.')' : '' }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6" id="destWrap" style="display:none">
                    <label class="form-label">Magasin de destination *</label>
                    <select name="destination_warehouse_id" class="form-select">
                        <option value="">— Choisir —</option>
                        @foreach($warehouses as $w)
                        <option value="{{ $w->id }}">{{ $w->name }}{{ $w->region ? ' ('.$w->region.')' : '' }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Produit officiel *</label>
                    <div class="position-relative" id="productPicker">
                        <input type="hidden" name="product_id" id="productId" required>
                        <input type="text" id="productSearch" class="form-control" placeholder="Rechercher un produit… (ex : riz, huile)" autocomplete="off" required>
                        <div id="productResults" class="list-group position-absolute w-100 shadow" style="z-index:1050; max-height:260px; overflow-y:auto; display:none;"></div>
                    </div>
                    <div class="form-text" id="productMeta">Catalogue officiel — {{ count($products) }} produits actifs. La saisie libre est désactivée.</div>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Unité</label>
                    <input type="text" id="productUnit" class="form-control" readonly placeholder="—">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Format contenant *</label>
                    <select name="format" id="productFormat" class="form-select" required disabled>
                        <option value="">— Choisir un produit d'abord —</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Quantité demandée (contenants) *</label>
                    <input type="number" name="quantity_requested" class="form-control" step="0.01" min="0.01" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Quantité en kg / L (optionnel)</label>
                    <input type="number" name="quantity_requested_kg" class="form-control" step="0.01" min="0">
                </div>
                <div class="col-12">
                    <label class="form-label">Instructions / consignes</label>
                    <textarea name="instructions" class="form-control" rows="4" placeholder="Objet de l'opération, justificatifs attendus, consignes particulières…"></textarea>
                </div>
            </div>
            <div class="mt-4 d-flex gap-2">
                <button type="submit" class="btn btn-primary"><i class="fas fa-paper-plane me-1"></i>Transmettre à la DTL</button>
                <a href="{{ route('dg.stock-operations.index') }}" class="btn btn-outline-secondary">Annuler</a>
            </div>
        </form>
    </div>
</div>

<script>
document.getElementById('opType').addEventListener('change', function () {
    document.getElementById('destWrap').style.display = this.value === 'transfer' ? '' : 'none';
});

// Sélecteur produit catalogue officiel — recherche instantanée côté client.
(function () {
    const products = @json($products);
    const search = document.getElementById('productSearch');
    const results = document.getElementById('productResults');
    const hidden = document.getElementById('productId');
    const unitBox = document.getElementById('productUnit');
    const formatSel = document.getElementById('productFormat');
    const meta = document.getElementById('productMeta');
    let selected = null;

    function fmt(f) { return String(f).replace(/\.0+$/, '').replace(/(\.\d*?)0+$/, '$1'); }

    function render(list) {
        if (!list.length) {
            results.innerHTML = '<div class="list-group-item text-muted">Aucun produit actif ne correspond.</div>';
        } else {
            results.innerHTML = list.map(p =>
                '<button type="button" class="list-group-item list-group-item-action" data-id="' + p.id + '">' +
                '<strong>' + p.name + '</strong>' +
                ' <span class="badge bg-light text-dark border ms-1">' + p.unit + '</span>' +
                (p.category ? ' <small class="text-muted">' + p.category + '</small>' : '') +
                '</button>'
            ).join('');
        }
        results.style.display = 'block';
    }

    function filter() {
        const q = search.value.trim().toLowerCase();
        if (selected) { hidden.value = ''; selected = null; formatSel.innerHTML = '<option value="">— Choisir un produit d\'abord —</option>'; formatSel.disabled = true; unitBox.value = ''; }
        render(products.filter(p => !q || p.name.toLowerCase().includes(q) || (p.category || '').toLowerCase().includes(q)).slice(0, 30));
    }

    search.addEventListener('input', filter);
    search.addEventListener('focus', filter);

    results.addEventListener('mousedown', function (e) {
        const btn = e.target.closest('button[data-id]');
        if (!btn) return;
        e.preventDefault();
        const p = products.find(x => String(x.id) === btn.dataset.id);
        if (!p) return;
        selected = p;
        hidden.value = p.id;
        search.value = p.name;
        unitBox.value = p.unit;
        meta.textContent = 'Produit #' + p.id + ' — ' + (p.container_label || 'contenants') + ' — formats autorisés du catalogue.';
        formatSel.innerHTML = '<option value="">— Choisir le format —</option>' +
            (p.formats_kg || []).map(f => '<option value="' + f + '">' + fmt(f) + ' ' + p.unit + '</option>').join('');
        formatSel.disabled = false;
        results.style.display = 'none';
    });

    document.addEventListener('click', function (e) {
        if (!document.getElementById('productPicker').contains(e.target)) results.style.display = 'none';
    });

    document.querySelector('form').addEventListener('submit', function (e) {
        if (!hidden.value) {
            e.preventDefault();
            search.focus();
            meta.textContent = 'Sélectionnez un produit officiel dans la liste (aucune saisie libre).';
            meta.classList.add('text-danger', 'fw-bold');
        }
    });
})();
</script>
@endsection
