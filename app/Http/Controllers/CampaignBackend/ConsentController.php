<?php

namespace App\Http\Controllers\CampaignBackend;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ConsentController extends Controller
{
    public function index(Request $request): View
    {
        $campaign = $request->user()->campaign;

        return view('campaign.consent', [
            'campaign' => $campaign,
            'summary' => $campaign->consents()
                ->selectRaw('scope, status, count(*) as n')
                ->groupBy('scope', 'status')
                ->get()
                ->groupBy('scope')
                ->map(fn ($rows) => $rows->pluck('n', 'status')),
            'log' => $campaign->consents()->latest('created_at')->latest('id')->paginate(30),
        ]);
    }
}
