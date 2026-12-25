<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; background: #f5f5f5; padding: 20px; }
        .container { max-width: 600px; margin: 0 auto; background: #fff; border-radius: 8px; overflow: hidden; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .header { background: linear-gradient(135deg, #166534, #15803d); color: #fff; padding: 25px; text-align: center; }
        .header h1 { margin: 0; font-size: 22px; }
        .content { padding: 30px; }
        .info-box { background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 8px; padding: 15px; margin: 20px 0; }
        .info-box table { width: 100%; border-collapse: collapse; }
        .info-box td { padding: 6px 0; font-size: 14px; }
        .info-box td:first-child { color: #666; width: 45%; }
        .info-box td:last-child { font-weight: 600; }
        .btn { display: inline-block; background: #15803d; color: #fff; padding: 12px 28px; border-radius: 6px; text-decoration: none; font-weight: 600; margin-top: 10px; }
        .footer { background: #f9fafb; padding: 20px; text-align: center; font-size: 12px; color: #888; }
    </style>
</head>
<body>
<div class="container">
    <div class="header">
        <h1>Votre ticket de retrait est disponible</h1>
    </div>
    <div class="content">
        <p>Bonjour <b>{{ $demande->full_name }}</b>,</p>
        <p>Bonne nouvelle : votre demande d'aide a été approuvée et votre ticket de retrait a été émis. Vous pouvez le télécharger depuis le suivi de votre demande et le présenter (imprimé ou sur téléphone) au point de retrait.</p>
        <div class="info-box">
            <table>
                <tr><td>Référence de votre demande</td><td>{{ $demande->tracking_code }}</td></tr>
                <tr><td>Numéro de ticket</td><td>{{ $ticket->ticket_code }}</td></tr>
                <tr><td>Lieu de retrait</td><td>{{ $ticket->pickupLabel() }}</td></tr>
                @if($ticket->pickup_date)
                <tr><td>Date de retrait</td><td>{{ $ticket->pickup_date->format('d/m/Y') }}</td></tr>
                @endif
                <tr><td>Contenu du kit</td><td>
                    @foreach($ticket->items as $item)
                        {{ $item->label }} : {{ rtrim(rtrim(number_format($item->quantity, 2), '0'), '.') }} {{ $item->unit }}@if(!$loop->last), @endif
                    @endforeach
                </td></tr>
            </table>
        </div>
        @if($ticket->pickup_instructions)
        <p><b>Instructions :</b> {{ $ticket->pickup_instructions }}</p>
        @endif
        <p>Pour télécharger votre ticket, rendez-vous sur le suivi de demande avec votre référence <b>{{ $demande->tracking_code }}</b> :</p>
        <p style="text-align:center">
            <a class="btn" href="{{ url('/suivi') }}">Consulter mon suivi</a>
        </p>
    </div>
    <div class="footer">
        CSAR — Commissariat à la Sécurité Alimentaire et à la Résilience<br>
        Ceci est un message automatique, merci de ne pas y répondre.
    </div>
</div>
</body>
</html>
