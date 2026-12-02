<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CampaignMessage extends Model
{
    protected $fillable = ['campaign_id', 'user_id', 'audience', 'body', 'recipients', 'excluded'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
