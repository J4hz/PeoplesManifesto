<?php

namespace App\Http\Controllers\CampaignSite;

use App\Http\Controllers\Controller;
use App\Models\Campaign;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class SiteController extends Controller
{
    public function home(Campaign $campaign): View
    {
        return view('campaign-site.home', [
            'campaign' => $campaign,
            'raised' => $this->raisedByTopic($campaign),
            'total' => $campaign->issues()->count(),
        ]);
    }

    public function about(Campaign $campaign): View
    {
        return view('campaign-site.about', ['campaign' => $campaign]);
    }

    public function agenda(Campaign $campaign): View
    {
        return view('campaign-site.agenda', [
            'campaign' => $campaign,
            'raised' => $this->raisedByTopic($campaign),
        ]);
    }

    public function privacy(Campaign $campaign): View
    {
        return view('campaign-site.privacy', ['campaign' => $campaign]);
    }

    /**
     * Totals only. Individual issues are never shown on the public site.
     *
     * @return Collection<string, int>
     */
    private function raisedByTopic(Campaign $campaign)
    {
        return $campaign->issues()
            ->selectRaw('category, count(*) as n')
            ->groupBy('category')
            ->orderByDesc('n')
            ->pluck('n', 'category');
    }
}
