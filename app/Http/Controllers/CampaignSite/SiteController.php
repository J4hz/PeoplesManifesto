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
        $raised = $this->raisedByTopic($campaign);

        return view('campaign-site.home', [
            'campaign' => $campaign,
            'raised' => $raised,
            'total' => $campaign->issues()->count(),
            'supporters' => $campaign->people()->count(),
            'board' => $this->board($campaign, $raised),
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
     * Topic totals for the whole ward and for each polling centre, read by the
     * area board on the home page. Counts only, never what anyone wrote.
     *
     * @return array<int, array{area: string, total: int, topics: list<array{label: string, n: int}>}>
     */
    private function board(Campaign $campaign, $raised): array
    {
        $label = fn ($category) => __('civic.category.'.$category);
        $shape = fn ($rows) => collect($rows)->sortDesc()->take(5)->map(fn ($n, $c) => ['label' => $label($c), 'n' => (int) $n])->values()->all();

        $areas = [['area' => 'Whole ward', 'total' => (int) $raised->sum(), 'topics' => $shape($raised)]];

        $byCentre = $campaign->issues()->whereNotNull('centre')
            ->selectRaw('centre, category, count(*) as n')
            ->groupBy('centre', 'category')
            ->get()
            ->groupBy('centre');

        foreach ($campaign->centres() as $centre) {
            $rows = ($byCentre[$centre] ?? collect())->pluck('n', 'category');
            $areas[] = ['area' => $centre, 'total' => (int) $rows->sum(), 'topics' => $shape($rows)];
        }

        return $areas;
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
