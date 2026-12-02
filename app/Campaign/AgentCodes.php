<?php

namespace App\Campaign;

use App\Jobs\SendSms;
use App\Models\Agent;
use App\Models\AgentCode;
use Illuminate\Support\Facades\Hash;

/**
 * One-time sign-in codes for agents. Only a hash is stored.
 */
class AgentCodes
{
    public function issue(Agent $agent): string
    {
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        AgentCode::where('agent_id', $agent->id)->delete();
        AgentCode::create([
            'agent_id' => $agent->id,
            'code_hash' => Hash::make($code),
            'expires_at' => now()->addMinutes((int) config('campaign.agent_codes.ttl_minutes')),
        ]);

        SendSms::dispatch((string) $agent->phone, 'Your agent sign-in code is '.$code.'. It expires in '.config('campaign.agent_codes.ttl_minutes').' minutes. Do not share it.');

        return $code;
    }

    public function check(Agent $agent, string $code): bool
    {
        $record = AgentCode::where('agent_id', $agent->id)->latest('id')->first();

        if ($record === null || $record->expires_at->isPast() || $record->attempts >= (int) config('campaign.agent_codes.max_attempts')) {
            return false;
        }

        if (! Hash::check($code, $record->code_hash)) {
            $record->increment('attempts');

            return false;
        }

        $record->delete();

        return true;
    }
}
