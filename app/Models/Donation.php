<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Donation extends Model
{
    protected $fillable = ['campaign_id', 'phone_hash', 'amount', 'reference', 'status'];

    protected $hidden = ['phone_hash'];
}
