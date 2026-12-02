<?php

namespace App\Http\Controllers\CampaignBackend;

use App\Campaign\Verification;
use App\Http\Controllers\Controller;
use App\Http\Requests\CampaignBackend\EnterFiguresRequest;
use App\Models\ResultForm;
use App\Services\PhotoStore;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * The verification room. The verifier sees the photo and types the figures
 * again. The agent's figures are never sent to this page.
 */
class VerifyController extends Controller
{
    public function next(Request $request, Verification $verification): View
    {
        $user = $request->user();
        $form = $verification->next($user);

        return view('campaign.verify', [
            'campaign' => $user->campaign,
            'form' => $form?->load('station'),
            'candidates' => $user->campaign->candidates,
            'waiting' => ResultForm::whereHas('station', fn ($q) => $q->where('campaign_id', $user->campaign_id))
                ->where('status', ResultForm::STATUS_PENDING)->whereNull('verifier_figures')->count(),
        ]);
    }

    public function store(EnterFiguresRequest $request, ResultForm $form, Verification $verification): RedirectResponse
    {
        abort_unless($form->station->campaign_id === $request->user()->campaign_id, 404);

        $form = $verification->enter($form, $request->user(), $request->figures());

        $status = $form->status === ResultForm::STATUS_VERIFIED
            ? 'Both entries match. '.$form->station->label().' is verified.'
            : 'The entries do not match or a check failed. '.$form->station->label().' has gone to a supervisor.';

        return redirect()->route('campaign.verify')->with($form->status === ResultForm::STATUS_VERIFIED ? 'status' : 'warning', $status);
    }

    public function photo(Request $request, ResultForm $form, PhotoStore $photos): StreamedResponse
    {
        abort_unless($form->station->campaign_id === $request->user()->campaign_id, 404);
        abort_unless($photos->exists($form->photo_path), 404);

        return $photos->response($form->photo_path, [
            'Content-Type' => 'image/jpeg',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
