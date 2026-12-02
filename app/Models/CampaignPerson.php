<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Supporters and volunteers. One row per phone number per campaign.
 */
class CampaignPerson extends Model
{
    public const ROLE_SUPPORTER = 'supporter';

    public const ROLE_VOLUNTEER = 'volunteer';

    protected $table = 'campaign_people';

    protected $fillable = ['campaign_id', 'name', 'phone', 'phone_hash', 'centre', 'role', 'channel', 'sms_updates'];

    protected $hidden = ['phone', 'phone_hash'];

    protected function casts(): array
    {
        return ['phone' => 'encrypted', 'sms_updates' => 'boolean'];
    }

    public function maskedPhone(): string
    {
        return '07** *** '.substr((string) $this->phone, -3);
    }
}
