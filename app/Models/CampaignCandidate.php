<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CampaignCandidate extends Model
{
    protected $fillable = ['campaign_id', 'name', 'is_ours', 'position'];

    protected function casts(): array
    {
        return ['is_ours' => 'boolean'];
    }
}
