<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CourrierCirculation extends Model
{
    protected $fillable = [
        'courrier_id', 'direction', 'instructions', 'instructions_particulieres',
        'instructed_by', 'instructed_at', 'statut',
        'received_at', 'started_at', 'response_text',
        'response_file_path', 'response_file_name', 'responded_at',
        'difficulte_text', 'closed_at',
    ];

    protected $casts = [
        'instructions' => 'array',
        'instructed_at' => 'datetime',
        'received_at' => 'datetime',
        'started_at' => 'datetime',
        'responded_at' => 'datetime',
        'closed_at' => 'datetime',
    ];

    public function courrier(): BelongsTo
    {
        return $this->belongsTo(Courrier::class);
    }

    public function instructor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'instructed_by');
    }

    /** Libellés lisibles des instructions cochées par le DG. */
    public function instructionsLabels(): array
    {
        return collect($this->instructions ?? [])
            ->map(fn ($key) => Courrier::INSTRUCTIONS[$key] ?? $key)
            ->values()
            ->all();
    }

    public function statutLabel(): string
    {
        return [
            'transmis' => 'Transmis',
            'accuse_reception' => 'Réception accusée',
            'en_cours' => 'Traitement en cours',
            'repondu' => 'Répondu',
            'difficulte' => 'Difficulté signalée',
            'cloture' => 'Clôturé',
        ][$this->statut] ?? $this->statut;
    }
}
