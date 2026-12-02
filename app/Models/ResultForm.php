<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * A photographed result form and the two independent entries of its figures:
 * the agent's at the station and a verifier's in the verification room.
 *
 * Figures are stored as {"candidates": {"<candidate id>": votes}, "rejected": n, "total": n}.
 */
class ResultForm extends Model
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_FLAGGED = 'flagged';

    public const STATUS_VERIFIED = 'verified';

    protected $fillable = [
        'polling_station_id', 'agent_id', 'photo_path', 'source', 'photo_latitude', 'photo_longitude',
        'photo_distance_m', 'photo_taken_at', 'agent_figures', 'verifier_figures', 'checks', 'verifier_id',
        'status', 'flag_reason', 'resolved_by', 'verified_at',
    ];

    protected function casts(): array
    {
        return [
            'agent_figures' => 'array',
            'verifier_figures' => 'array',
            'checks' => 'array',
            'photo_taken_at' => 'datetime',
            'verified_at' => 'datetime',
            'photo_latitude' => 'float',
            'photo_longitude' => 'float',
        ];
    }

    public function station(): BelongsTo
    {
        return $this->belongsTo(PollingStation::class, 'polling_station_id');
    }

    public function agent(): BelongsTo
    {
        return $this->belongsTo(Agent::class);
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verifier_id');
    }

    public function resolver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }

    public function payout(): HasOne
    {
        return $this->hasOne(Payout::class);
    }

    /**
     * The figures that count: the verifier's once verified, since a supervisor
     * writes the settled figures there when resolving a mismatch.
     *
     * @return array{candidates: array<string, int>, rejected: int, total: int}|null
     */
    public function finalFigures(): ?array
    {
        return $this->status === self::STATUS_VERIFIED ? $this->verifier_figures : null;
    }
}
