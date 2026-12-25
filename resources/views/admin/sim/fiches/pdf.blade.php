<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <style>
        @page { margin: 24px 28px; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 8.5px; color: #1f2d27; }
        h1 { font-size: 15px; color: #0a4a22; margin: 0 0 2px; }
        .sub { color: #6b7a72; margin-bottom: 10px; }
        table { width: 100%; border-collapse: collapse; }
        th { background: #0e5f2c; color: #fff; padding: 5px 4px; text-align: left; font-size: 7.5px; text-transform: uppercase; }
        td { padding: 4px; border-bottom: 1px solid #e3ebe6; }
        .n { text-align: right; }
        tr:nth-child(even) td { background: #f6faf7; }
    </style>
</head>
<body>
    <h1>SIM CSAR — Relevés de prix</h1>
    <div class="sub">République du Sénégal · Commissariat à la Sécurité Alimentaire et à la Résilience · Édité le {{ $generatedAt->format('d/m/Y H:i') }} · {{ $rows->count() }} ligne(s)</div>
    <table>
        <thead><tr><th>Date</th><th>Sem.</th><th>Type</th><th>Marché</th><th>Enquêteur</th><th>Produit</th><th class="n">Qté</th><th class="n">Prod.</th><th class="n">Détail</th><th class="n">Demi-gros</th><th class="n">Gros</th><th>Statut</th></tr></thead>
        <tbody>
        @foreach($rows as $r)
            <tr>
                <td>{{ optional($r->collection_date)->format('d/m/Y') }}</td>
                <td>{{ $r->week_label }}</td>
                <td>{{ ($r->survey_type ?? '') === 'consommation' ? 'Conso.' : 'Collecte' }}</td>
                <td>{{ $r->market_name }}</td>
                <td>{{ $r->collector_name }}</td>
                <td>{{ $r->product_name }}</td>
                <td class="n">{{ $r->quantity_collected }}</td>
                <td class="n">{{ $r->price > 0 ? $r->price : '' }}</td>
                <td class="n">{{ $r->retail_price }}</td>
                <td class="n">{{ $r->semi_wholesale_price }}</td>
                <td class="n">{{ $r->wholesale_price }}</td>
                <td>{{ \App\Models\SimFiche::STATUSES[$r->fiche_status]['label'] ?? '' }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>
</body>
</html>
