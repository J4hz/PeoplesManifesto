<?php

namespace App\Http\Controllers\CampaignSite;

use App\Campaign\IssueIntake;
use App\Http\Controllers\Controller;
use App\Http\Requests\CampaignSite\RaiseIssueRequest;
use App\Models\Campaign;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class IssueController extends Controller
{
    public function create(Campaign $campaign): View
    {
        return view('campaign-site.raise', ['campaign' => $campaign]);
    }

    public function store(RaiseIssueRequest $request, Campaign $campaign, IssueIntake $intake): RedirectResponse
    {
        $issue = $intake->raise($campaign, $request->issue(), 'web');
        $group = $issue->join_group ? $intake->groupFor($issue) : null;

        return redirect()->route('site.raise.thanks', $campaign)->with([
            'group_url' => $group?->invite_url,
            'follow_up' => $issue->office_follow_up,
        ]);
    }

    public function thanks(Campaign $campaign): View
    {
        return view('campaign-site.raise-thanks', ['campaign' => $campaign]);
    }
}
