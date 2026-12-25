@extends('layouts.public')
@section('title', 'Suivi de votre demande')
@section('content')
<section class="container py-5" style="max-width:900px">
    <h1>Suivi de votre demande</h1>
    @if(session('tracking_error'))
        <p role="alert" class="alert alert-danger">{{ session('tracking_error') }}</p>
    @endif
    @foreach($errors->all() as $error)
        <p role="alert" class="alert alert-danger">{{ $error }}</p>
    @endforeach

    @if($dossier ?? null)
        <h2>{{ $dossier->tracking_code }}</h2>
        <p><strong>Statut : {{ $dossier->status_label }}</strong></p>
        <dl>
            <dt>Demandeur</dt><dd>{{ $dossier->full_name }}</dd>
            <dt>Objet</dt><dd>{{ $dossier->subject }}</dd>
            <dt>Description</dt><dd>{{ $dossier->description }}</dd>
        </dl>
        @if($dossier->public_reason)
            <p><strong>Réponse du CSAR :</strong> {{ $dossier->public_reason }}</p>
        @endif
        <h3>Historique de votre demande</h3>
        <ol>
            @foreach($dossier->timeline as $step)
                <li class="mb-3">
                    <time datetime="{{ $step['timestamp'] }}">{{ \Carbon\Carbon::parse($step['timestamp'])->format('d/m/Y H:i') }}</time>
                    — {{ $step['label'] }}
                    @if($step['reason'])<p>{{ $step['reason'] }}</p>@endif
                </li>
            @endforeach
        </ol>
        @if($dossier->aid_ticket ?? null)
            <div class="card p-4 my-4" style="border:2px solid #166534; background:#f0fdf4">
                <h3 style="color:#166534">🎫 Votre ticket de retrait</h3>
                @if($dossier->aid_ticket->status === 'collected')
                    <p><strong>Kit remis</strong> le {{ \Carbon\Carbon::parse($dossier->aid_ticket->collected_at)->format('d/m/Y à H:i') }}.</p>
                @else
                    <p>Votre aide est prête. Présentez ce ticket au point de retrait : le QR code sera scanné lors de la remise de votre kit.</p>
                @endif
                @if($ticketQrSvg ?? null)
                    <div style="text-align:center; margin:12px 0; padding:10px; background:#fff; border-radius:8px; display:inline-block; width:100%;">
                        <div style="max-width:240px; margin:0 auto;">{!! $ticketQrSvg !!}</div>
                        <p style="margin:6px 0 0; font-size:0.9em; color:#555;">
                            Présentez ce QR code au magasinier
                            @if($dossier->aid_ticket->ready ?? false)
                                — <strong style="color:#166534">votre kit est prêt ✓</strong>
                            @endif
                            <br><small>Si le scan ne marche pas, le magasinier peut saisir le numéro du ticket manuellement.</small>
                        </p>
                    </div>
                @elseif(($dossier->aid_ticket->ready ?? false) && $dossier->aid_ticket->status !== 'collected')
                    <p style="color:#166534"><strong>✓ Votre kit est prêt</strong> — vous pouvez venir le récupérer.</p>
                @endif
                <dl>
                    <dt>Numéro du ticket</dt><dd><strong style="font-size:1.2em; letter-spacing:1px;">{{ $dossier->aid_ticket->ticket_code }}</strong></dd>
                    <dt>Lieu de retrait</dt><dd><strong>{{ $dossier->aid_ticket->pickup_label }}</strong></dd>
                    @if($dossier->aid_ticket->pickup_date ?? null)
                        <dt>Date de retrait</dt><dd><strong>à partir du {{ $dossier->aid_ticket->pickup_date }}</strong></dd>
                    @endif
                    @if($dossier->aid_ticket->pickup_instructions)
                        <dt>Instructions</dt><dd>{{ $dossier->aid_ticket->pickup_instructions }}</dd>
                    @endif
                    <dt>Contenu du kit</dt>
                    <dd>
                        <ul class="mb-0">
                            @foreach($dossier->aid_ticket->items as $item)
                                <li>{{ $item['label'] }} : <strong>{{ rtrim(rtrim(number_format($item['quantity'], 2), '0'), '.') }} {{ $item['unit'] }}</strong></li>
                            @endforeach
                        </ul>
                    </dd>
                </dl>
                <a class="btn btn-success" href="{{ $dossier->aid_ticket->download_url }}">Télécharger mon ticket (PDF avec QR code)</a>
            </div>
        @endif
        <a class="btn btn-primary" href="{{ route('track.download.direct', ['code' => $dossier->tracking_code]) }}">Télécharger le récépissé PDF</a>
        <p class="mt-3"><a href="{{ route('suivi.direct') }}">Consulter une autre demande</a></p>
    @else
        @if($notFound ?? false)
            <p role="alert" class="alert alert-danger">Référence introuvable. Vérifiez le numéro indiqué sur votre récépissé.</p>
        @endif
        <p>Saisissez la référence indiquée sur votre récépissé de dépôt pour consulter l'état de votre demande.</p>
        <form method="POST" action="{{ route('suivi.track.direct') }}" class="card p-4">
            @csrf
            <label for="tracking_code">Référence de la demande</label>
            <input class="form-control mb-3" id="tracking_code" name="tracking_code" maxlength="40" required value="{{ old('tracking_code', $reference ?? '') }}" placeholder="CSAR-XXXXXXXXXXXX" autocomplete="off">
            <button class="btn btn-primary" type="submit">Consulter ma demande</button>
        </form>
        <p class="mt-3 text-muted small">La référence figure sur le récépissé remis lors du dépôt (format CSAR-XXXXXXXXXXXX). Si vous l'avez perdue, contactez le CSAR au +221 77 645 92 42.</p>
    @endif
</section>
@endsection
