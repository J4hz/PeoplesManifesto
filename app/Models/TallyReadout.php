<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TallyReadout extends Model
{
    public const OUTCOME_MATCH = 'match';

    public const OUTCOME_MISMATCH = 'mismatch';

    public const OUTCOME_NO_FORM = 'no_form';

    protected $fillable = ['polling_station_id', 'agent_id', 'figures', 'outcome', 'objection_note', 'objection_outcome'];

    protected function casts(): array
    {
        return ['figures' => 'array'];
    }

    public function station(): BelongsTo
    {
        return $this->belongsTo(PollingStation::class, 'polling_station_id');
    }

    public function agent(): BelongsTo
    {
        return $this->belongsTo(Agent::class);
    }
}
