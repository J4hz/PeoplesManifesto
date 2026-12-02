<?php

namespace App\Http\Controllers\Agent;

use App\Campaign\LiveTally;
use App\Http\Controllers\Controller;
use App\Http\Requests\Agent\ReadoutRequest;
use App\Models\PollingStation;
use App\Models\TallyReadout;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Tally-centre mode. The agent types each station's figures as the returning
 * officer reads them out, and sees at once whether they match our verified form.
 */
class TallyCentreController extends Controller
{
    public function index(Request $request): View
    {
        $agent = $request->user('agent');
        $campaign = $agent->campaign;
        $stationId = $request->integer('station') ?: null;

        return view('agent.tally', [
            'agent' => $agent,
            'campaign' => $campaign,
            'stations' => $campaign->stations()->with(['readouts' => fn ($q) => $q->latest('id')])->get(),
            'station' => $stationId ? $campaign->stations()->find($stationId) : null,
            'candidates' => $campaign->candidates,
        ]);
    }

    public function store(ReadoutRequest $request, LiveTally $tally): RedirectResponse
    {
        $agent = $request->user('agent');
        $station = PollingStation::where('campaign_id', $agent->campaign_id)->findOrFail($request->integer('station_id'));

        $readout = new TallyReadout([
            'polling_station_id' => $station->id,
            'agent_id' => $agent->id,
            'figures' => $request->figures(),
            'objection_note' => $request->input('objection_note'),
        ]);
        $readout->outcome = $tally->compare($readout);
        $readout->save();

        return redirect()->route('agent.tally')->with($readout->outcome === TallyReadout::OUTCOME_MISMATCH ? 'warning' : 'status', match ($readout->outcome) {
            TallyReadout::OUTCOME_MATCH => $station->label().': matches our verified form.',
            TallyReadout::OUTCOME_MISMATCH => $station->label().': does not match our verified form. Object now and ask for the original form. The evidence pack is ready for the campaign.',
            default => $station->label().': recorded. We have no verified form for this station yet.',
        });
    }
}
