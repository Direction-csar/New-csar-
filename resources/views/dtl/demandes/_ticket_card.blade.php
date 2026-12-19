        <div class="card border-0 shadow-sm mb-3">
            <div class="card-header bg-white fw-bold"><i class="fas fa-ticket-alt me-2 text-danger"></i>Ticket de retrait du demandeur</div>
            <div class="card-body">
                @php $ticket = $demande->aidTicket; @endphp
                @if($ticket && $ticket->status !== 'cancelled')
                    <div class="mb-2">
                        <span class="badge bg-dark fs-6">{{ $ticket->ticket_code }}</span>
                        @if($ticket->status === 'collected')
                            <span class="badge bg-success">Kit remis le {{ $ticket->collected_at?->format('d/m/Y à H:i') }}</span>
                        @else
                            <span class="badge bg-primary">Émis — en attente de retrait</span>
                        @endif
                    </div>
                    <table class="table table-sm small mb-2">
                        <tr><td class="text-muted" style="width:140px">Lieu de retrait</td><td><b>{{ $ticket->pickupLabel() }}</b></td></tr>
                        @if($ticket->pickup_date)
                            <tr><td class="text-muted">Date de retrait</td><td><b>{{ $ticket->pickup_date->format('d/m/Y') }}</b></td></tr>
                        @endif
                        @if($ticket->pickup_instructions)
                            <tr><td class="text-muted">Instructions</td><td>{{ $ticket->pickup_instructions }}</td></tr>
                        @endif
                        <tr><td class="text-muted">Contenu du kit</td><td>
                            @foreach($ticket->items as $item)
                                <span class="badge bg-light text-dark border">{{ $item->label }} : {{ rtrim(rtrim(number_format($item->quantity, 2), '0'), '.') }} {{ $item->unit }}</span>
                            @endforeach
                        </td></tr>
                        <tr><td class="text-muted">Émis le</td><td>{{ $ticket->issued_at?->format('d/m/Y à H:i') }}</td></tr>
                        @if($ticket->status === 'collected' && $ticket->collector)
                            <tr><td class="text-muted">Scanné par</td><td>{{ $ticket->collector->name }}{{ $ticket->scan_location ? ' — ' . $ticket->scan_location : '' }}</td></tr>
                        @endif
                    </table>
                    @if($ticket->status !== 'collected')
                    <form method="POST" action="{{ route('dtl.demandes.ticket.cancel', $demande->id) }}"
                          onsubmit="return confirm('Annuler ce ticket ? Le demandeur ne pourra plus l\'utiliser.')">
                        @csrf
                        <button class="btn btn-outline-danger btn-sm"><i class="fas fa-ban me-1"></i>Annuler le ticket</button>
                    </form>
                    @endif
                @elseif(in_array($demande->workflow_status, ['approuvee', 'en_cours_traitement'], true))
                    <p class="small text-muted">Émettez le ticket que le demandeur téléchargera depuis son suivi et présentera au magasin pour récupérer son kit (scan à l'arrivée).</p>
                    <form method="POST" action="{{ route('dtl.demandes.ticket.store', $demande->id) }}">
                        @csrf
                        <div class="mb-2">
                            <label class="form-label small fw-bold">Entrepôt de retrait</label>
                            <select name="warehouse_id" class="form-select form-select-sm">
                                <option value="">— Choisir un entrepôt —</option>
                                @foreach($warehouses as $wh)<option value="{{ $wh->id }}">{{ $wh->name }}</option>@endforeach
                            </select>
                        </div>
                        <div class="mb-2">
                            <label class="form-label small fw-bold">Ou lieu de retrait libre</label>
                            <input type="text" name="pickup_location" class="form-control form-control-sm" placeholder="Ex. Sous-préfecture de Mbour, mairie de...">
                        </div>
                        <div class="mb-2">
                            <label class="form-label small fw-bold">Date de retrait prévue</label>
                            <input type="date" name="pickup_date" class="form-control form-control-sm" min="{{ now()->toDateString() }}">
                        </div>
                        <div class="mb-2">
                            <label class="form-label small fw-bold">Composition du kit <span class="text-danger">*</span></label>
                            <div id="ticketItems">
                                <div class="row g-1 mb-1 ticket-item">
                                    <div class="col-5"><input type="text" name="items[0][label]" class="form-control form-control-sm" placeholder="Ex. Riz" required list="productList"></div>
                                    <div class="col-3"><input type="number" step="0.01" min="0.01" name="items[0][quantity]" class="form-control form-control-sm" placeholder="Qté" required></div>
                                    <div class="col-3"><input type="text" name="items[0][unit]" class="form-control form-control-sm" value="kg" required></div>
                                    <div class="col-1"><button type="button" class="btn btn-sm btn-outline-danger" onclick="this.closest('.ticket-item').remove()">×</button></div>
                                </div>
                            </div>
                            <datalist id="productList">
                                @foreach($products as $p)<option value="{{ $p->name }}">@endforeach
                            </datalist>
                            <button type="button" class="btn btn-outline-secondary btn-sm mt-1" onclick="addTicketItem()"><i class="fas fa-plus"></i> Ajouter une ligne</button>
                        </div>
                        <div class="mb-2">
                            <label class="form-label small fw-bold">Instructions pour le demandeur</label>
                            <textarea name="pickup_instructions" class="form-control form-control-sm" rows="2"
                                placeholder="Ex. Présentez-vous du lundi au vendredi de 9h à 16h avec votre CNI et ce ticket."></textarea>
                        </div>
                        <button class="btn btn-danger btn-sm"><i class="fas fa-ticket-alt me-1"></i>Émettre le ticket</button>
                    </form>
                    <script>
                    let ticketItemIndex = 1;
                    function addTicketItem() {
                        const container = document.getElementById('ticketItems');
                        const row = document.createElement('div');
                        row.className = 'row g-1 mb-1 ticket-item';
                        row.innerHTML =
                            '<div class="col-5"><input type="text" name="items[' + ticketItemIndex + '][label]" class="form-control form-control-sm" placeholder="Ex. Riz" required list="productList"></div>' +
                            '<div class="col-3"><input type="number" step="0.01" min="0.01" name="items[' + ticketItemIndex + '][quantity]" class="form-control form-control-sm" placeholder="Qté" required></div>' +
                            '<div class="col-3"><input type="text" name="items[' + ticketItemIndex + '][unit]" class="form-control form-control-sm" value="kg" required></div>' +
                            '<div class="col-1"><button type="button" class="btn btn-sm btn-outline-danger" onclick="this.closest(\'.ticket-item\').remove()">×</button></div>';
                        container.appendChild(row);
                        ticketItemIndex++;
                    }
                    </script>
                @else
                    <div class="alert alert-light border small mb-0">Le ticket pourra être émis une fois le dossier approuvé.</div>
                @endif
            </div>
        </div>
