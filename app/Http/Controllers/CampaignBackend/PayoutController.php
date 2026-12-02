<?php

namespace App\Http\Controllers\CampaignBackend;

use App\Http\Controllers\Controller;
use App\Jobs\SendPayout;
use App\Models\Payout;
use App\Payments\PaystackEvents;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PayoutController extends Controller
{
    public function index(Request $request): View
    {
        $campaign = $request->user()->campaign;
        $payouts = Payout::with(['agent.station', 'form'])
            ->whereHas('agent', fn ($q) => $q->where('campaign_id', $campaign->id))
            ->latest()
            ->get();

        return view('campaign.payouts', [
            'campaign' => $campaign,
            'payouts' => $payouts,
            'totals' => $payouts->groupBy('status')->map(fn ($rows) => ['count' => $rows->count(), 'amount' => $rows->sum('amount')]),
            'live' => filled(config('services.paystack.secret_key')),
        ]);
    }

    public function retry(Request $request, Payout $payout, AuditLogger $audit): RedirectResponse
    {
        $this->authorizeCampaign($request, $payout);
        abort_unless($payout->status === Payout::STATUS_FAILED, 422);

        $audit->record('payout.retried', $payout);
        SendPayout::dispatch($payout->id);

        return back()->with('status', 'Payment sent again to Paystack.');
    }

    /**
     * Demo only: plays the part of Paystack's webhook, through the same handler.
     */
    public function confirm(Request $request, Payout $payout, PaystackEvents $events): RedirectResponse
    {
        $this->authorizeCampaign($request, $payout);
        $events->handle(['event' => 'transfer.success', 'data' => ['reference' => $payout->reference]]);

        return back()->with('status', 'Paystack confirmation received. The payment is marked paid.');
    }

    private function authorizeCampaign(Request $request, Payout $payout): void
    {
        abort_unless($payout->agent->campaign_id === $request->user()->campaign_id, 404);
    }
}
