<?php

namespace App\Http\Controllers\Demo;

use App\Http\Controllers\Controller;
use App\Models\Campaign;
use Illuminate\View\View;

class GuideController extends Controller
{
    public function __invoke(): View
    {
        $campaign = Campaign::where('slug', 'amina-wekesa')->first();

        return view('demo.guide', [
            'campaign' => $campaign,
            'demos' => $campaign ? $this->demos($campaign) : [],
        ]);
    }

    /**
     * @return list<array{title: string, who: string, url: string, login: ?string}>
     */
    private function demos(Campaign $campaign): array
    {
        return [
            ['title' => 'Campaign website', 'who' => 'What residents see: agenda, People\'s Manifesto, join and donate', 'url' => route('site.home', $campaign), 'login' => null],
            ['title' => 'Campaign backend', 'who' => 'Campaign manager: issues, supporters, groups, messages, agents, consent', 'url' => route('campaign.overview'), 'login' => 'campaign@manifesto.test'],
            ['title' => 'Agent web app', 'who' => 'Polling agents on their phones: check in, photograph the form', 'url' => route('agent.home'), 'login' => '0700 000 110'],
            ['title' => 'Verification room and live tally', 'who' => 'Verifiers and the campaign manager on election night', 'url' => route('campaign.verify'), 'login' => 'verifier@manifesto.test'],
            ['title' => 'SMS and USSD phone', 'who' => 'A phone simulator for residents without a smartphone', 'url' => route('demo.phone'), 'login' => null],
            ['title' => 'Office website after the win', 'who' => 'Promises with progress and the public issue tracker', 'url' => route('office.home', $campaign), 'login' => null],
            ['title' => 'Office backend', 'who' => 'The leader\'s dashboard, with consented campaign issues carried over', 'url' => route('dashboard'), 'login' => 'amina@manifesto.test'],
        ];
    }
}
