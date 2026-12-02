<?php

namespace App\Http\Controllers\CampaignBackend;

use App\Campaign\Figures;
use App\Campaign\LiveTally;
use App\Http\Controllers\Controller;
use App\Models\PollingStation;
use App\Models\ResultForm;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TallyController extends Controller
{
    public function index(Request $request, LiveTally $tally): View
    {
        $campaign = $request->user()->campaign;

        return view('campaign.tally', [
            'campaign' => $campaign,
            'tally' => $tally->for($campaign),
            'stations' => $campaign->stations()->with(['forms' => fn ($q) => $q->whereIn('status', ['pending', 'flagged', 'verified']), 'readouts'])->get(),
        ]);
    }

    /**
     * Everything needed to object to a figure at the tally centre or in a
     * petition, on one printable page.
     */
    public function evidence(Request $request, PollingStation $station): View
    {
        $campaign = $request->user()->campaign;
        abort_unless($station->campaign_id === $campaign->id, 404);

        $form = $station->forms()->where('status', ResultForm::STATUS_VERIFIED)->with(['agent', 'verifier', 'resolver', 'payout'])->first()
            ?? $station->forms()->latest('id')->with(['agent', 'verifier'])->first();

        return view('campaign.evidence', [
            'campaign' => $campaign,
            'station' => $station,
            'form' => $form,
            'readouts' => $station->readouts()->with('agent')->latest()->get(),
            'incidents' => $station->incidents()->with('agent')->get(),
            'candidates' => $campaign->candidates,
            'differences' => fn (array $a, array $b) => Figures::differences($a, $b),
        ]);
    }
}
