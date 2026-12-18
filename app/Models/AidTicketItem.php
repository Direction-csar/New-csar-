<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AidTicketItem extends Model
{
    protected $fillable = ['aid_ticket_id', 'product_id', 'label', 'quantity', 'unit'];

    protected $casts = ['quantity' => 'float'];

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(AidTicket::class, 'aid_ticket_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
