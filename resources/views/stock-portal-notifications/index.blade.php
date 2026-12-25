@extends('layouts.stock-portal')

@section('title', 'Mes notifications - ' . $portalLabel)
@section('page-title', 'Mes notifications')
@section('breadcrumb', 'CSAR › ' . $portalLabel . ' › Notifications')

@section('content')
<div class="csar-card">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div class="btn-group" role="group" aria-label="Filtres notifications">
            <a href="?filter=all" class="btn btn-sm {{ $filter === 'all' ? 'btn-primary' : 'btn-outline-primary' }}">
                <i class="fas fa-list"></i> Toutes
            </a>
            <a href="?filter=unread" class="btn btn-sm {{ $filter === 'unread' ? 'btn-primary' : 'btn-outline-primary' }}">
                <i class="fas fa-envelope"></i> Non lues
                @if($unreadCount > 0)<span class="badge bg-danger ms-1">{{ $unreadCount }}</span>@endif
            </a>
            <a href="?filter=read" class="btn btn-sm {{ $filter === 'read' ? 'btn-primary' : 'btn-outline-primary' }}">
                <i class="fas fa-envelope-open"></i> Lues
            </a>
        </div>
        @if($unreadCount > 0)
        <form method="POST" action="{{ route($portal . '.notifications.mark-all-read') }}">
            @csrf
            <button type="submit" class="btn btn-sm btn-outline-secondary">
                <i class="fas fa-check-double"></i> Tout marquer comme lu
            </button>
        </form>
        @endif
    </div>

    @if($notifications->isEmpty())
    <div class="text-center py-5 text-muted">
        <i class="fas fa-bell-slash fa-3x mb-3" style="opacity:.3"></i>
        <p class="mb-0 fw-semibold">Aucune notification</p>
        <small>
            @if($filter === 'unread') Vous avez tout lu — aucune notification en attente.
            @elseif($filter === 'read') Aucune notification lue pour le moment.
            @else Vous serez notifié ici des événements de vos opérations de stock.
            @endif
        </small>
    </div>
    @else
    <div class="list-group list-group-flush">
        @foreach($notifications as $n)
        <div class="list-group-item d-flex align-items-start gap-3 px-0 {{ $n->read ? '' : 'bg-light' }}" style="border-left:3px solid {{ $n->read ? 'transparent' : '#1a5f9e' }}; padding-left:10px;">
            <div class="flex-shrink-0 mt-1">
                <span class="d-inline-flex align-items-center justify-content-center rounded-circle"
                      style="width:38px;height:38px;background:{{ $n->read ? '#e9ecef' : '#e3f0fb' }};color:{{ $n->read ? '#6c757d' : '#1a5f9e' }}">
                    <i class="fas {{ $n->icon ?? 'fa-bell' }}"></i>
                </span>
            </div>
            <div class="flex-grow-1">
                <div class="d-flex justify-content-between align-items-start gap-2">
                    <div>
                        <span class="fw-semibold {{ $n->read ? 'text-muted' : '' }}">{{ $n->title }}</span>
                        @unless($n->read)<span class="badge bg-primary ms-1" style="font-size:.65rem">Nouveau</span>@endunless
                        <div class="small {{ $n->read ? 'text-muted' : '' }}">{{ $n->message }}</div>
                    </div>
                    <small class="text-muted text-nowrap" title="{{ $n->created_at?->format('d/m/Y H:i:s') }}">
                        {{ $n->created_at?->format('d/m/Y H:i') }}
                    </small>
                </div>
                <div class="mt-1 d-flex gap-2">
                    @if($n->action_url)
                    <a href="{{ route($portal . '.notifications.open', $n->id) }}" class="btn btn-xs btn-outline-primary btn-sm py-0 px-2" style="font-size:.78rem">
                        <i class="fas fa-arrow-right"></i> Ouvrir l'opération
                    </a>
                    @endif
                    @unless($n->read)
                    <button type="button" class="btn btn-xs btn-link text-muted py-0 px-1 mark-read-btn" data-id="{{ $n->id }}" style="font-size:.78rem">
                        Marquer comme lue
                    </button>
                    @endunless
                </div>
            </div>
        </div>
        @endforeach
    </div>
    <div class="mt-3">{{ $notifications->links() }}</div>
    @endif
</div>
@endsection

@section('scripts')
<script>
document.querySelectorAll('.mark-read-btn').forEach(function (btn) {
    btn.addEventListener('click', function () {
        fetch('{{ url($portal . "/notifications") }}/' + btn.dataset.id + '/mark-read', {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content, 'Accept': 'application/json' }
        }).then(function () { location.reload(); });
    });
});
</script>
@endsection
