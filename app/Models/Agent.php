<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;

/**
 * A polling or tally-centre agent. Signs in to the agent web app with a phone
 * number and a one-time code, never a password.
 */
class Agent extends Authenticatable
{
    public const ROLE_STATION = 'station';

    public const ROLE_TALLY = 'tally';

    public const STAGE_TRAINED = 'trained';

    public const STAGE_CONFIRMED = 'confirmed';

    protected $fillable = [
        'campaign_id', 'polling_station_id', 'name', 'phone', 'phone_hash', 'role', 'stage',
        'paystack_recipient', 'checked_in_at', 'check_in_latitude', 'check_in_longitude', 'check_in_distance_m',
    ];

    protected $hidden = ['phone', 'phone_hash', 'remember_token'];

    protected function casts(): array
    {
        return [
            'phone' => 'encrypted',
            'checked_in_at' => 'datetime',
            'check_in_latitude' => 'float',
            'check_in_longitude' => 'float',
        ];
    }

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(Campaign::class);
    }

    public function station(): BelongsTo
    {
        return $this->belongsTo(PollingStation::class, 'polling_station_id');
    }

    public function forms(): HasMany
    {
        return $this->hasMany(ResultForm::class);
    }

    public function payouts(): HasMany
    {
        return $this->hasMany(Payout::class);
    }

    public function isTally(): bool
    {
        return $this->role === self::ROLE_TALLY;
    }

    public function maskedPhone(): string
    {
        return '07** *** '.substr((string) $this->phone, -3);
    }
}
