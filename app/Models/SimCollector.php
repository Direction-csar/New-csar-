<?php

namespace App\Models;

use Illuminate\Auth\Authenticatable;
use Illuminate\Contracts\Auth\Authenticatable as AuthenticatableContract;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Laravel\Sanctum\HasApiTokens;

class SimCollector extends Model implements AuthenticatableContract
{
    use Authenticatable, HasApiTokens;

    protected $hidden = ['password_hash', 'remember_token'];
    protected $fillable = [
        'name',
        'email',
        'phone',
        'password_hash',
        'assigned_zones',
        'status',
        'last_sync',
        'total_collections',
        'read_notifications_at'
    ];

    protected $casts = [
        'assigned_zones' => 'array',
        'last_sync' => 'datetime',
        'total_collections' => 'integer',
        'read_notifications_at' => 'datetime'
    ];

    public function mobileCollections(): HasMany
    {
        return $this->hasMany(SimMobileCollection::class, 'collector_id');
    }

    public function syncLogs(): HasMany
    {
        return $this->hasMany(SimSyncLog::class, 'collector_id');
    }

    public function getAuthPasswordName(): string
    {
        return 'password_hash';
    }

    public function getRememberTokenName(): string
    {
        return '';
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function canAccessZone(string $zone): bool
    {
        return in_array($zone, $this->assigned_zones ?? []);
    }

    public function incrementCollectionCount(): void
    {
        $this->increment('total_collections');
        $this->update(['last_sync' => now()]);
    }
}
