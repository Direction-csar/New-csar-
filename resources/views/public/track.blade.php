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
