<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Ticket de retrait {{ $ticket->ticket_code }} - CSAR</title>
    <style>
        @page { margin: 12mm 15mm; size: A4; }
        body {
            font-family: 'DejaVu Sans', Arial, sans-serif;
            font-size: 11px;
            line-height: 1.5;
            color: #222;
            margin: 0;
        }
        .header {
            text-align: center;
            border-bottom: 3px solid #166534;
            padding-bottom: 12px;
            margin-bottom: 18px;
        }
        .header .org {
            font-size: 10px;
            letter-spacing: 1px;
            color: #555;
            text-transform: uppercase;
        }
        .header h1 {
            font-size: 20px;
            color: #166534;
            margin: 4px 0 2px;
        }
        .header .subtitle { font-size: 11px; color: #555; }
        .ticket-box {
            border: 2px dashed #166534;
            border-radius: 8px;
            padding: 18px;
        }
        .row { display: table; width: 100%; }
        .col-left { display: table-cell; vertical-align: top; width: 60%; padding-right: 15px; }
        .col-right { display: table-cell; vertical-align: top; width: 40%; text-align: center; }
        .code {
            font-size: 22px;
            font-weight: bold;
            letter-spacing: 2px;
            color: #111;
            background: #f0fdf4;
            border: 1px solid #166534;
            padding: 6px 12px;
            display: inline-block;
            margin-bottom: 12px;
        }
        table.info { width: 100%; border-collapse: collapse; margin-top: 6px; }
        table.info td { padding: 4px 6px; vertical-align: top; }
        table.info td.label { color: #666; width: 130px; font-size: 10px; text-transform: uppercase; }
        table.kit { width: 100%; border-collapse: collapse; margin-top: 10px; }
        table.kit th {
            background: #166534; color: #fff; padding: 5px 8px;
            font-size: 10px; text-align: left; text-transform: uppercase;
        }
        table.kit td { border-bottom: 1px solid #ddd; padding: 5px 8px; }
        .instructions {
            background: #fffbeb;
            border-left: 4px solid #d97706;
            padding: 8px 12px;
            margin-top: 12px;
            font-size: 10.5px;
        }
        .qr-img { width: 180px; height: 180px; }
        .qr-caption { font-size: 9px; color: #666; margin-top: 4px; }
        .footer {
            margin-top: 20px;
            text-align: center;
            font-size: 9px;
            color: #777;
            border-top: 1px solid #ddd;
            padding-top: 8px;
        }
        .status-collected {
            color: #b91c1c;
            font-weight: bold;
            border: 2px solid #b91c1c;
            padding: 4px 10px;
            display: inline-block;
            margin-top: 8px;
            text-transform: uppercase;
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="org">Commissariat à la Sécurité Alimentaire et à la Résilience</div>
        <h1>TICKET DE RETRAIT</h1>
        <div class="subtitle">Aide alimentaire — République du Sénégal</div>
    </div>

    <div class="ticket-box">
        <div class="row">
            <div class="col-left">
                <div class="code">{{ $ticket->ticket_code }}</div>

                <table class="info">
                    <tr>
                        <td class="label">Bénéficiaire</td>
                        <td><b>{{ $demande->full_name }}</b></td>
                    </tr>
                    <tr>
                        <td class="label">Référence dossier</td>
                        <td>{{ $demande->tracking_code }}</td>
                    </tr>
                    <tr>
                        <td class="label">Lieu de retrait</td>
                        <td><b>{{ $ticket->pickupLabel() }}</b></td>
                    </tr>
                    <tr>
                        <td class="label">Émis le</td>
                        <td>{{ $ticket->issued_at?->format('d/m/Y') }}</td>
                    </tr>
                </table>

                <table class="kit">
                    <thead>
                        <tr><th>Produit</th><th>Quantité</th></tr>
                    </thead>
                    <tbody>
                        @foreach($ticket->items as $item)
                            <tr>
                                <td>{{ $item->label }}</td>
                                <td><b>{{ rtrim(rtrim(number_format($item->quantity, 2), '0'), '.') }} {{ $item->unit }}</b></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>

                @if($ticket->pickup_instructions)
                    <div class="instructions">
                        <b>Instructions :</b> {{ $ticket->pickup_instructions }}
                    </div>
                @endif

                @if($ticket->status === 'collected')
                    <div class="status-collected">Kit déjà remis le {{ $ticket->collected_at?->format('d/m/Y') }}</div>
                @endif
            </div>
            <div class="col-right">
                <div class="qr-img">{!! $qrSvg !!}</div>
                <div class="qr-caption">Présentez ce QR code au magasin.<br>Il sera scanné lors de la remise du kit.</div>
            </div>
        </div>
    </div>

    <div class="footer">
        Ce ticket est strictement personnel et utilisable une seule fois. Toute reproduction est inutilisable :
        le système enregistre chaque scan. — CSAR, Sicap Liberté 6, Dakar — www.csar.sn
    </div>
</body>
</html>
