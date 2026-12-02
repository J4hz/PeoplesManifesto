<?php

namespace App\Http\Controllers\CampaignBackend;

use App\Campaign\Figures;
use App\Campaign\Verification;
use App\Http\Controllers\Controller;
use App\Http\Requests\CampaignBackend\ResolveFormRequest;
use App\Models\ResultForm;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReviewController extends Controller
{
    public function index(Request $request): View
    {
        $campaign = $request->user()->campaign;

        return view('campaign.review-list', [
            'campaign' => $campaign,
            'forms' => ResultForm::with(['station', 'agent'])
                ->whereHas('station', fn ($q) => $q->where('campaign_id', $campaign->id))
                ->where('status', ResultForm::STATUS_FLAGGED)
                ->oldest()
                ->get(),
        ]);
    }

    public function show(Request $request, ResultForm $form): View
    {
        $campaign = $request->user()->campaign;
        abort_unless($form->station->campaign_id === $campaign->id, 404);

        return view('campaign.review', [
            'campaign' => $campaign,
            'form' => $form->load(['station', 'agent', 'verifier']),
            'candidates' => $campaign->candidates,
            'diff' => $form->verifier_figures ? Figures::differences($form->agent_figures, $form->verifier_figures) : [],
        ]);
    }

    public function store(ResolveFormRequest $request, ResultForm $form, Verification $verification): RedirectResponse
    {
        abort_unless($form->station->campaign_id === $request->user()->campaign_id, 404);

        $verification->resolve($form, $request->user(), $request->figures(), $request->string('note')->toString());

        return redirect()->route('campaign.review')->with('status', $form->station->label().' is verified and on the live tally. The agent\'s payment has been released.');
    }
}
