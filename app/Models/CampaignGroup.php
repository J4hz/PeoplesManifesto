<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CampaignGroup extends Model
{
    protected $fillable = ['campaign_id', 'category', 'centre', 'invite_url', 'members', 'moderator'];
}
