<?php

namespace App\Http\Controllers\CampaignBackend;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

class GroupController extends Controller
{
    public function index(Request $request): View
    {
        $campaign = $request->user()->campaign;

        return view('campaign.groups', [
            'campaign' => $campaign,
            'groups' => $campaign->groups()->orderBy('category')->orderBy('centre')->get(),
            'waiting' => $campaign->issues()->where('join_group', true)->selectRaw('category, count(*) as n')->groupBy('category')->pluck('n', 'category'),
        ]);
    }
}
