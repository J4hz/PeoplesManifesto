<?php

namespace App\Http\Controllers\Agent;

use App\Http\Controllers\Controller;
use App\Http\Requests\Agent\CheckInRequest;
use App\Http\Requests\Agent\IncidentRequest;
use App\Models\Incident;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        $agent = $request->user('agent');
        if ($agent->isTally()) {
            return redirect()->route('agent.tally');
        }

        $station = $agent->station;

        return view('agent.home', [
            'agent' => $agent,
            'station' => $station,
            'form' => $station?->forms()->whereIn('status', ['pending', 'flagged', 'verified'])->latest('id')->with('payout')->first(),
            'incidents' => Incident::where('agent_id', $agent->id)->latest()->get(),
        ]);
    }

    public function checkIn(CheckInRequest $request): RedirectResponse
    {
        $agent = $request->user('agent');
        $station = $agent->station;
        abort_if($station === null, 404);

        [$lat, $lng] = $request->position($station);
        $distance = $lat !== null ? $station->distanceTo($lat, $lng) : null;

        $agent->forceFill([
            'checked_in_at' => now(),
            'check_in_latitude' => $lat,
            'check_in_longitude' => $lng,
            'check_in_distance_m' => $distance,
        ])->save();

        $far = $distance !== null && $distance > (int) config('campaign.checks.check_in_distance_m');

        return redirect()->route('agent.home')->with($far ? 'warning' : 'status', match (true) {
            $distance === null => 'Checked in. Your phone did not share a location, so the coordinator will call to confirm.',
            $far => "Checked in, but you are {$distance} m from the station. Your coordinator has been told.",
            default => "Checked in at {$station->label()}.",
        });
    }

    public function incident(IncidentRequest $request): RedirectResponse
    {
        $agent = $request->user('agent');
        abort_if($agent->station === null, 404);

        Incident::create([
            'agent_id' => $agent->id,
            'polling_station_id' => $agent->polling_station_id,
            'type' => $request->string('type')->toString(),
            'note' => $request->input('note'),
        ]);

        return redirect()->route('agent.home')->with('status', 'Incident sent to the campaign.');
    }
}
