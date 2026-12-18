<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CourrierEvent extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['courrier_id', 'circulation_id', 'user_id', 'action', 'details'];

    protected $casts = ['created_at' => 'datetime'];

    public function courrier(): BelongsTo
    {
        return $this->belongsTo(Courrier::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
