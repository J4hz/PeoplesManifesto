<?php

namespace App\Http\Controllers\CampaignBackend;

use App\Http\Controllers\Controller;
use App\Models\Agent;
use App\Models\CampaignPerson;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OverviewController extends Controller
{
    public function index(Request $request): View
    {
        $campaign = $request->user()->campaign;
        $issues = $campaign->issues();

        $byCentre = $campaign->issues()
            ->selectRaw('category, centre, count(*) as n')
            ->groupBy('category', 'centre')
            ->get()
            ->groupBy('category')
            ->map(fn ($rows, $category) => [
                'category' => $category,
                'total' => $rows->sum('n'),
                'centres' => $rows->whereNotNull('centre')->sortByDesc('n')->take(2)->pluck('centre')->all(),
            ])
            ->sortByDesc('total')
            ->values();

        return view('campaign.overview', [
            'campaign' => $campaign,
            'stats' => [
                'issues' => $issues->count(),
                'supporters' => $campaign->people()->count(),
                'volunteers' => $campaign->people()->where('role', CampaignPerson::ROLE_VOLUNTEER)->count(),
                'sms' => $campaign->people()->where('sms_updates', true)->count(),
                'stations' => $campaign->stations()->count(),
                'agents' => $campaign->agents()->where('role', Agent::ROLE_STATION)->whereNotNull('polling_station_id')->count(),
                'group_members' => (int) $campaign->groups()->sum('members'),
                'days' => max(0, (int) now()->startOfDay()->diffInDays($campaign->election_on, false)),
            ],
            'topics' => $byCentre,
            'recent' => $campaign->issues()->latest()->limit(5)->get(),
        ]);
    }
}
