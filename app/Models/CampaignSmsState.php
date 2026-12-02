<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CampaignSmsState extends Model
{
    protected $fillable = ['campaign_id', 'phone_hash', 'state', 'campaign_issue_id'];
}
