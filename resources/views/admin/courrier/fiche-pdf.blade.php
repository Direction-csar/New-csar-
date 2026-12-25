<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>Fiche de circulation — {{ $courrier->numero_reference }}</title>
    <style>
        @page { margin: 18mm 15mm; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #000; background: #fff; }
        .header { text-align: center; border-bottom: 2px solid #000; padding-bottom: 8px; margin-bottom: 12px; }
        .header img { height: 55px; }
        .header h1 { font-size: 15px; margin: 4px 0 0; text-transform: uppercase; }
        .header .subtitle { font-size: 12px; font-weight: bold; margin-top: 4px; }
        table { width: 100%; border-collapse: collapse; }
        .info td { border: 1px solid #000; padding: 5px 7px; vertical-align: top; }
        .info td.label { width: 32%; font-weight: bold; background: #f0f0f0; }
        .section-title { font-weight: bold; text-transform: uppercase; font-size: 11px; margin: 12px 0 4px; border-bottom: 1px solid #000; padding-bottom: 2px; }
        .circ td, .circ th { border: 1px solid #000; padding: 4px 6px; font-size: 10px; }
        .circ th { background: #f0f0f0; }
        .checkbox { display: inline-block; width: 10px; height: 10px; border: 1px solid #000; margin-right: 4px; vertical-align: middle; }
        .instructions-grid td { border: 1px solid #000; padding: 4px 6px; width: 50%; font-size: 10px; }
        .particulieres { border: 1px solid #000; min-height: 60px; padding: 6px; margin-top: 6px; }
        .footer { margin-top: 18px; font-size: 9px; text-align: center; color: #333; }
        .sign-row td { border: none; padding-top: 24px; font-size: 10px; }
    </style>
</head>
<body>

<div class="header">
    @if($logoBase64)
        <img src="{{ $logoBase64 }}" alt="CSAR">
    @endif
    <h1>Commissariat à la Sécurité Alimentaire et à la Résilience</h1>
    <div class="subtitle">FICHE DE CIRCULATION DU COURRIER</div>
</div>

<table class="info">
    <tr>
        <td class="label">Numéro d'ordre</td>
        <td><strong>{{ $courrier->numero_reference }}</strong></td>
    </tr>
    <tr>
        <td class="label">Type</td>
        <td>{{ $courrier->type === 'arrivee' ? 'COURRIER ARRIVÉE' : 'COURRIER DÉPART' }}
            @if($courrier->priorite === 'urgente') — <strong>URGENT</strong> @endif
            @if($courrier->priorite === 'confidentielle') — <strong>CONFIDENTIEL</strong> @endif
        </td>
    </tr>
    <tr>
        <td class="label">{{ $courrier->type === 'arrivee' ? 'Origine' : 'Destinataire' }}</td>
        <td>{{ $courrier->type === 'arrivee' ? $courrier->origine : $courrier->destinataire }}</td>
    </tr>
    <tr>
        <td class="label">Objet</td>
        <td>{{ $courrier->objet }}</td>
    </tr>
    <tr>
        <td class="label">Date de {{ $courrier->type === 'arrivee' ? 'réception' : 'envoi' }}</td>
        <td>{{ optional($courrier->date_reception ?? $courrier->date_envoi)->format('d/m/Y') }}</td>
    </tr>
    @if($courrier->reference_courrier)
        <tr><td class="label">Référence du document</td><td>{{ $courrier->reference_courrier }}</td></tr>
    @endif
    @if($courrier->echeance)
        <tr><td class="label">Échéance de traitement</td><td><strong>{{ $courrier->echeance->format('d/m/Y') }}</strong></td></tr>
    @endif
</table>

<div class="section-title">Circuit de lecture</div>
<table class="instructions-grid">
    <tr>
        @foreach(\App\Models\Courrier::LECTURE_CIRCUIT as $key => $label)
            <td>
                <span class="checkbox" style="{{ in_array($key, $courrier->lecture_circuit ?? []) ? 'background:#000' : '' }}"></span>
                {{ $label }}
            </td>
        @endforeach
    </tr>
</table>

<div class="section-title">Destinataires et instructions du Directeur général</div>

@if($courrier->circulations->isNotEmpty())
    @foreach($courrier->circulations as $circulation)
        <table class="circ" style="margin-bottom:8px">
            <tr>
                <th style="width:22%">Destinataire</th>
                <td><strong>{{ $circulation->direction }}</strong></td>
                <th style="width:22%">Statut</th>
                <td style="width:20%">{{ $circulation->statutLabel() }}</td>
            </tr>
            <tr>
                <th>Instructions</th>
                <td colspan="3">
                    @foreach(\App\Models\Courrier::INSTRUCTIONS as $key => $label)
                        <span class="checkbox" style="{{ in_array($key, $circulation->instructions ?? []) ? 'background:#000' : '' }}"></span>
                        {{ $label }}@if(!$loop->last) &nbsp;·&nbsp; @endif
                    @endforeach
                </td>
            </tr>
            <tr>
                <th>Instructions particulières</th>
                <td colspan="3">{{ $circulation->instructions_particulieres ?: '—' }}</td>
            </tr>
            <tr>
                <th>Instruit par / le</th>
                <td colspan="3">
                    {{ $circulation->instructor?->name ?? 'Le Directeur général' }}
                    — {{ optional($circulation->instructed_at)->format('d/m/Y à H:i') }}
                </td>
            </tr>
        </table>
    @endforeach
@else
    <table class="instructions-grid">
        @foreach(\App\Models\Courrier::INSTRUCTIONS as $key => $label)
            @if($loop->odd)<tr>@endif
                <td><span class="checkbox"></span> {{ $label }}</td>
            @if($loop->even)</tr>@endif
            @if($loop->last && $loop->odd)</tr>@endif
        @endforeach
    </table>

    <div class="section-title">Instructions particulières</div>
    <div class="particulieres"></div>

    <table class="sign-row">
        <tr>
            <td style="width:60%">Fait à Dakar, le {{ now()->format('d/m/Y') }}</td>
            <td style="text-align:center"><strong>Le Directeur général</strong></td>
        </tr>
    </table>
@endif

<div class="footer">
    CSAR — Fiche de circulation générée le {{ now()->format('d/m/Y à H:i') }}
    @if($courrier->creator) — enregistré par {{ $courrier->creator->name }} @endif
</div>

</body>
</html>
