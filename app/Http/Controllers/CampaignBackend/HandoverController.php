<?php

namespace App\Http\Controllers\CampaignBackend;

use App\Campaign\Handover;
use App\Http\Controllers\Controller;
use App\Http\Requests\CampaignBackend\HandoverRequest;
use App\Models\Leader;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HandoverController extends Controller
{
    public function show(Request $request): View
    {
        $campaign = $request->user()->campaign;

        return view('campaign.handover', [
            'campaign' => $campaign,
            'waiting' => $campaign->issues()->where('office_follow_up', true)->whereNull('carried_at')->whereNotNull('phone')->count(),
            'carried' => $campaign->issues()->whereNotNull('carried_at')->count(),
            'stays' => $campaign->issues()->where('office_follow_up', false)->count(),
            'leader' => Leader::whereHas('office', fn ($q) => $q->where('type', $campaign->office_type)->where('jurisdiction_type', 'ward')->where('jurisdiction_id', $campaign->ward_id))
                ->where('is_current', true)->first(),
        ]);
    }

    public function store(HandoverRequest $request, Handover $handover): RedirectResponse
    {
        $count = $handover->run($request->user()->campaign, $request->user());

        return redirect()->route('campaign.handover')->with('status', "{$count} ".str('issue')->plural($count).' carried over to the office.');
    }
}
