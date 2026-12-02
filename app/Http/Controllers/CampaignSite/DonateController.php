<?php

namespace App\Http\Controllers\CampaignSite;

use App\Http\Controllers\Controller;
use App\Http\Requests\CampaignSite\DonateRequest;
use App\Models\Campaign;
use App\Models\Donation;
use App\Payments\PaystackClient;
use App\Services\IdentityHasher;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Illuminate\View\View;

class DonateController extends Controller
{
    public function create(Campaign $campaign): View
    {
        return view('campaign-site.donate', ['campaign' => $campaign]);
    }

    /**
     * The donation is marked paid only when Paystack's webhook confirms it.
     */
    public function store(DonateRequest $request, Campaign $campaign, IdentityHasher $hasher, PaystackClient $paystack): RedirectResponse
    {
        $donation = Donation::create([
            'campaign_id' => $campaign->id,
            'phone_hash' => $hasher->phone($request->phone()),
            'amount' => $request->integer('amount'),
            'reference' => 'don-'.Str::ulid(),
            'status' => 'pending',
        ]);

        $paystack->chargeMpesa($request->phone(), $donation->amount, $donation->reference);

        $status = 'Check your phone for the M-Pesa prompt and enter your PIN to finish.';
        if (config('civic.demo.enabled')) {
            $status .= ' This is a demo, so no prompt is sent and no money moves.';
        }

        return redirect()->route('site.donate', $campaign)->with('status', $status);
    }
}
