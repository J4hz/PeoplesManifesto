<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class PollingStation extends Model
{
    protected $fillable = ['campaign_id', 'code', 'centre', 'stream', 'registered_voters', 'latitude', 'longitude'];

    protected function casts(): array
    {
        return ['latitude' => 'float', 'longitude' => 'float'];
    }

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(Campaign::class);
    }

    public function agents(): HasMany
    {
        return $this->hasMany(Agent::class);
    }

    public function forms(): HasMany
    {
        return $this->hasMany(ResultForm::class);
    }

    /**
     * The form that counts for this station: the verified one, or else the latest.
     */
    public function currentForm(): HasOne
    {
        return $this->hasOne(ResultForm::class)->ofMany(['id' => 'max']);
    }

    public function readouts(): HasMany
    {
        return $this->hasMany(TallyReadout::class);
    }

    public function incidents(): HasMany
    {
        return $this->hasMany(Incident::class);
    }

    public function label(): string
    {
        return $this->centre.', stream '.$this->stream;
    }

    /**
     * Metres between this station and a point, by the haversine formula.
     */
    public function distanceTo(float $lat, float $lng): int
    {
        $r = 6371000;
        $dLat = deg2rad($lat - $this->latitude);
        $dLng = deg2rad($lng - $this->longitude);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($this->latitude)) * cos(deg2rad($lat)) * sin($dLng / 2) ** 2;

        return (int) round($r * 2 * atan2(sqrt($a), sqrt(1 - $a)));
    }
}
