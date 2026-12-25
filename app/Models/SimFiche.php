<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class SimFiche extends Model
{
    public const STATUS_DRAFT = 'draft';
    public const STATUS_SUBMITTED = 'submitted';
    public const STATUS_VALIDATED = 'validated';
    public const STATUS_REJECTED = 'rejected';

    public const STATUSES = [
        self::STATUS_DRAFT => ['label' => 'Brouillon', 'class' => 'draft'],
        self::STATUS_SUBMITTED => ['label' => 'À valider', 'class' => 'pending'],
        self::STATUS_VALIDATED => ['label' => 'Validée', 'class' => 'ok'],
        self::STATUS_REJECTED => ['label' => 'Rejetée', 'class' => 'ko'],
    ];

    public const SURVEY_TYPES = [
        'collecte' => 'Fiche enquête collecte',
        'consommation' => 'Fiche enquête consommation',
    ];

    protected $fillable = [
        'collector_id', 'created_by', 'sim_market_id', 'collected_on', 'iso_year', 'iso_week',
        'survey_type', 'status', 'observations', 'client_uuid', 'rejection_reason', 'reviewed_by', 'reviewed_at',
    ];

    protected $casts = [
        'collected_on' => 'date',
        'reviewed_at' => 'datetime',
        'iso_year' => 'integer',
        'iso_week' => 'integer',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $fiche) {
            $date = Carbon::parse($fiche->collected_on);
            $fiche->iso_year = $date->isoWeekYear;
            $fiche->iso_week = $date->isoWeek;
        });
    }

    public function collector(): BelongsTo
    {
        return $this->belongsTo(SimCollector::class, 'collector_id');
    }

    public function market(): BelongsTo
    {
        return $this->belongsTo(SimMarket::class, 'sim_market_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function releves(): HasMany
    {
        return $this->hasMany(SimMobileCollection::class, 'fiche_id');
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status]['label'] ?? $this->status;
    }

    public function getStatusClassAttribute(): string
    {
        return self::STATUSES[$this->status]['class'] ?? 'draft';
    }

    public function getWeekLabelAttribute(): string
    {
        return 'S' . str_pad((string) $this->iso_week, 2, '0', STR_PAD_LEFT) . '/' . $this->iso_year;
    }

    public function isLocked(): bool
    {
        return $this->status === self::STATUS_VALIDATED;
    }

    public static function attachReleve(SimMobileCollection $releve): self
    {
        $date = Carbon::parse($releve->collection_date);
        $type = $releve->survey_type ?: 'collecte';

        $fiche = self::firstOrCreate(
            [
                'collector_id' => $releve->collector_id,
                'sim_market_id' => $releve->market_id,
                'iso_year' => $date->isoWeekYear,
                'iso_week' => $date->isoWeek,
                'survey_type' => $type,
            ],
            ['collected_on' => $date->toDateString(), 'status' => self::STATUS_SUBMITTED]
        );

        if (in_array($fiche->status, [self::STATUS_VALIDATED, self::STATUS_REJECTED, self::STATUS_DRAFT], true)) {
            $fiche->update(['status' => self::STATUS_SUBMITTED, 'rejection_reason' => null]);
        }

        $releve->update(['fiche_id' => $fiche->id]);

        return $fiche;
    }
}
