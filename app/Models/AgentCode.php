<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AgentCode extends Model
{
    protected $fillable = ['agent_id', 'code_hash', 'attempts', 'expires_at'];

    protected function casts(): array
    {
        return ['expires_at' => 'datetime'];
    }
}
