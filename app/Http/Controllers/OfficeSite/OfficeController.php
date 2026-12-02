<?php

namespace App\Http\Controllers\OfficeSite;

use App\Http\Controllers\Controller;
use App\Models\Campaign;
use App\Models\IssueCluster;
use App\Models\Leader;
use App\Services\LeaderRecord;
use Illuminate\View\View;

/**
 * The public site after a win. Same address book as the campaign site, but it
 * now shows the agenda as promises with progress and the ward's open issues.
 */
class OfficeController extends Controller
{
    public function home(Campaign $campaign, LeaderRecord $record): View
    {
        $leader = $this->leader($campaign);

        return view('office-site.home', [
            'campaign' => $campaign,
            'leader' => $leader,
            'record' => $record->for($leader),
            'issues' => IssueCluster::where('ward_id', $campaign->ward_id)->visible()->openish()->ranked()->limit(5)->get(),
            'stats' => $this->stats($campaign),
        ]);
    }

    public function promises(Campaign $campaign): View
    {
        return view('office-site.promises', ['campaign' => $campaign, 'leader' => $this->leader($campaign)]);
    }

    public function issues(Campaign $campaign): View
    {
        return view('office-site.issues', [
            'campaign' => $campaign,
            'leader' => $this->leader($campaign),
            'open' => IssueCluster::where('ward_id', $campaign->ward_id)->visible()->openish()->ranked()->paginate(25),
            'done' => IssueCluster::where('ward_id', $campaign->ward_id)->where('status', IssueCluster::STATUS_DONE)->latest('done_at')->limit(10)->get(),
        ]);
    }

    private function leader(Campaign $campaign): Leader
    {
        $leader = Leader::whereHas('office', fn ($q) => $q->where('type', $campaign->office_type)->where('jurisdiction_type', 'ward')->where('jurisdiction_id', $campaign->ward_id))
            ->where('is_current', true)
            ->first();

        // Before a win there is no office to show.
        abort_if($leader === null, 404);

        return $leader;
    }

    /**
     * @return array<string, int>
     */
    private function stats(Campaign $campaign): array
    {
        $clusters = IssueCluster::where('ward_id', $campaign->ward_id)->visible();

        return [
            'open' => (clone $clusters)->openish()->count(),
            'done' => (clone $clusters)->where('status', IssueCluster::STATUS_DONE)->count(),
            'residents' => (int) (clone $clusters)->sum('resident_count'),
            'promises_done' => collect($campaign->agenda)->where('status', 'done')->count(),
        ];
    }
}
