<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class AidTicket extends Model
{
    public const STATUS_ISSUED = 'issued';
    public const STATUS_COLLECTED = 'collected';
    public const STATUS_CANCELLED = 'cancelled';

    protected $fillable = [
        'public_request_id', 'ticket_code', 'qr_token', 'status',
        'warehouse_id', 'pickup_location', 'pickup_date', 'pickup_instructions',
        'issued_by', 'issued_at', 'collected_at', 'collected_by', 'scan_location',
        'ready_at', 'ready_by',
    ];

    protected $casts = [
        'issued_at' => 'datetime',
        'pickup_date' => 'date',
        'collected_at' => 'datetime',
        'ready_at' => 'datetime',
    ];

    protected static function boot()
    {
        parent::boot();
        static::creating(function (AidTicket $ticket) {
            if (empty($ticket->ticket_code)) {
                do {
                    $code = 'TCK-' . strtoupper(Str::random(8));
                } while (static::where('ticket_code', $code)->exists());
                $ticket->ticket_code = $code;
            }
            if (empty($ticket->qr_token)) {
                $ticket->qr_token = 'aid_' . Str::random(40);
            }
        });
    }

    public function publicRequest(): BelongsTo
    {
        return $this->belongsTo(PublicRequest::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(AidTicketItem::class);
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function issuer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by');
    }

    public function collector(): BelongsTo
    {
        return $this->belongsTo(User::class, 'collected_by');
    }

    public function readyBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ready_by');
    }

    /** Le kit est-il prepare et pret a etre remis ? */
    public function isReady(): bool
    {
        return $this->ready_at !== null;
    }

    /** Lieu de retrait affiché au demandeur : entrepôt ou texte libre. */
    public function pickupLabel(): string
    {
        return $this->warehouse?->name ?? $this->pickup_location ?? 'Point de retrait CSAR';
    }

    public function totalQuantity(): float
    {
        return (float) $this->items->sum('quantity');
    }
}
