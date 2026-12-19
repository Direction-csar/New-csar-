<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Ticket {{ $ticket->ticket_code }} - CSAR</title>
    <style>
        @page { margin: 4mm 5mm; }
        html, body { background: #fff; }
        body {
            font-family: 'DejaVu Sans Mono', 'Courier', monospace;
            font-size: 8.5px;
            color: #000;
            margin: 0;
            padding: 0;
        }
        .center { text-align: center; }
        .logo { width: 55px; margin-bottom: 3px; }
        .org {
            font-weight: bold;
            font-size: 9.5px;
            letter-spacing: 0.5px;
            margin-top: 2px;
        }
        .doc-title {
            font-weight: bold;
            font-size: 10.5px;
            letter-spacing: 1px;
            margin-top: 3px;
        }
        .dash {
            border-top: 1px dashed #000;
            margin: 5px 0;
        }
        .copy-label {
            text-align: center;
            font-weight: bold;
            letter-spacing: 1px;
            padding: 2px 0;
        }
        table.fields { width: 100%; border-collapse: collapse; margin: 3px 0; }
        table.fields td {
            padding: 1.5px 0;
            vertical-align: top;
            font-size: 8.5px;
        }
        table.fields td.lbl { text-align: left; width: 42%; }
        table.fields td.val { text-align: right; font-weight: bold; }
        .qr-wrap { text-align: center; margin: 4px 0 2px; background: #fff; padding: 3mm 0; }
        table.qr {
            border-collapse: collapse;
            margin: 0 auto;
        }
        table.qr td {
            width: 1.55mm;
            height: 1.55mm;
            padding: 0;
            font-size: 0;
            line-height: 0;
        }
        table.qr td.b { background: #000; }
        table.qr td.w { background: #fff; }
        .scan-label {
            text-align: center;
            font-size: 8px;
            font-weight: bold;
            letter-spacing: 0.5px;
            margin: 3px 0 1px;
        }
        .section-title {
            text-align: center;
            font-weight: bold;
            font-size: 9px;
            letter-spacing: 0.5px;
            padding: 2px 0;
        }
        table.items { width: 100%; border-collapse: collapse; }
        table.items th {
            text-align: left;
            font-size: 8.5px;
            padding: 1px 0;
        }
        table.items th:last-child, table.items td:last-child { text-align: right; }
        table.items td { font-size: 8.5px; padding: 1px 0; }
        table.items tr.dots td {
            border-top: 1px dotted #999;
            font-size: 1px;
            padding: 0;
        }
        .meta-table { width: 100%; border-collapse: collapse; margin-top: 3px; }
        .meta-table td { font-size: 8px; padding: 1px 0; }
        .meta-table td.r { text-align: right; }
        .keep {
            text-align: center;
            font-size: 8px;
            margin-top: 6px;
        }
        .brand {
            text-align: center;
            font-weight: bold;
            font-size: 9px;
            margin-top: 4px;
        }
        .instructions-box {
            font-size: 7.8px;
            border: 1px solid #000;
            padding: 3px 5px;
            margin-top: 4px;
        }
        .collected-stamp {
            text-align: center;
            font-weight: bold;
            font-size: 10px;
            border: 2px solid #000;
            padding: 3px;
            margin-top: 6px;
        }
    </style>
</head>
<body>
    <div class="center">
        @if($logoBase64)
            <img src="{{ $logoBase64 }}" alt="CSAR" class="logo">
        @endif
        <div class="org">COMMISSARIAT À LA SÉCURITÉ<br>ALIMENTAIRE ET À LA RÉSILIENCE</div>
        <div class="doc-title">TICKET DE RETRAIT</div>
    </div>

    <div class="dash"></div>
    <div class="copy-label">COPIE CLIENT</div>
    <div class="dash"></div>

    <table class="fields">
        <tr>
            <td class="lbl">N° TICKET</td>
            <td class="val">{{ $ticket->ticket_code }}</td>
        </tr>
        <tr>
            <td class="lbl">BÉNÉFICIAIRE</td>
            <td class="val">{{ $demande->full_name }}</td>
        </tr>
        <tr>
            <td class="lbl">SITE</td>
            <td class="val">{{ $ticket->pickupLabel() }}</td>
        </tr>
        @if($ticket->pickup_date)
        <tr>
            <td class="lbl">DATE DE RETRAIT</td>
            <td class="val">{{ $ticket->pickup_date->format('d/m/Y') }}</td>
        </tr>
        @endif
        <tr>
            <td class="lbl">RÉF. DOSSIER</td>
            <td class="val">{{ $demande->tracking_code }}</td>
        </tr>
        <tr>
            <td class="lbl">DATE D'ÉMISSION</td>
            <td class="val">{{ $ticket->issued_at?->format('d/m/Y H:i') }}</td>
        </tr>
    </table>

    <div class="dash"></div>

    <div class="qr-wrap">
        <table class="qr">
            @for($y = 0; $y < $qrMatrix->getHeight(); $y++)
                <tr>
                    @for($x = 0; $x < $qrMatrix->getWidth(); $x++)
                        <td class="{{ $qrMatrix->get($x, $y) ? 'b' : 'w' }}"></td>
                    @endfor
                </tr>
            @endfor
        </table>
    </div>
    <div class="scan-label">SCANNEZ POUR VÉRIFIER LE TICKET</div>

    <div class="dash"></div>
    <div class="section-title">ARTICLES À RETIRER</div>

    <table class="items">
        <tr>
            <th>ARTICLE</th>
            <th>QUANTITÉ</th>
        </tr>
        <tr class="dots"><td colspan="2"></td></tr>
        @foreach($ticket->items as $item)
            <tr>
                <td>{{ $item->label }}</td>
                <td>{{ rtrim(rtrim(number_format($item->quantity, 2), '0'), '.') }} {{ $item->unit }}</td>
            </tr>
        @endforeach
    </table>

    @if($ticket->pickup_instructions)
        <div class="instructions-box">
            <b>INSTRUCTIONS :</b> {{ $ticket->pickup_instructions }}
        </div>
    @endif

    @if($ticket->status === 'collected')
        <div class="collected-stamp">KIT DÉJÀ REMIS LE {{ $ticket->collected_at?->format('d/m/Y') }}</div>
    @endif

    <div class="dash"></div>

    <table class="meta-table">
        <tr>
            <td>DATE : {{ now()->format('d/m/Y') }}</td>
            <td class="r">TICKET : {{ $ticket->ticket_code }}</td>
        </tr>
    </table>

    <div class="keep">
        Conservez ce ticket pour le retrait de<br>votre aide. Il ne peut servir qu'une seule fois.
    </div>
    <div class="brand">CSAR — Sécurité alimentaire et résilience</div>
</body>
</html>
