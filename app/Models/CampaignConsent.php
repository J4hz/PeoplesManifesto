<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Append-only record of every yes, no and withdrawal, with the wording version
 * the person saw. This is the proof of consent the Data Protection Act asks for.
 */
class CampaignConsent extends Model
{
    public const UPDATED_AT = null;

    public const SCOPE_SMS_UPDATES = 'sms_updates';

    public const SCOPE_GROUP = 'group';

    public const SCOPE_OFFICE = 'office_follow_up';

    protected $fillable = ['campaign_id', 'phone_hash', 'scope', 'channel', 'wording_version', 'status'];

    protected $hidden = ['phone_hash'];

    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }
}
