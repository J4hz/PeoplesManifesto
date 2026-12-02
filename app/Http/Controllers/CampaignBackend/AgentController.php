<?php

namespace App\Http\Controllers\CampaignBackend;

use App\Http\Controllers\Controller;
use App\Models\Agent;
use App\Models\Incident;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AgentController extends Controller
{
    public function index(Request $request): View
    {
        $campaign = $request->user()->campaign;

        return view('campaign.agents', [
            'campaign' => $campaign,
            'stations' => $campaign->stations()->with(['agents', 'currentForm.payout'])->get(),
            'tallyAgents' => $campaign->agents()->where('role', Agent::ROLE_TALLY)->get(),
            'incidents' => Incident::with(['agent', 'station'])
                ->whereHas('station', fn ($q) => $q->where('campaign_id', $campaign->id))
                ->latest()
                ->get(),
        ]);
    }
}
