<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * An issue raised on the campaign site, by SMS or by USSD. The phone number is
 * kept only when the person agreed to a follow-up or a group, and only until
 * the petition period ends.
 */
class CampaignIssue extends Model
{
    protected $fillable = [
        'campaign_id', 'centre', 'category', 'body', 'channel', 'phone', 'phone_hash',
        'office_follow_up', 'join_group', 'submission_id', 'carried_at',
    ];

    protected $hidden = ['phone', 'phone_hash'];

    protected function casts(): array
    {
        return [
            'phone' => 'encrypted',
            'office_follow_up' => 'boolean',
            'join_group' => 'boolean',
            'carried_at' => 'datetime',
        ];
    }

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(Campaign::class);
    }
}
