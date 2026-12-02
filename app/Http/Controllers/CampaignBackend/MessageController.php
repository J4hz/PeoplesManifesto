<?php

namespace App\Http\Controllers\CampaignBackend;

use App\Http\Controllers\Controller;
use App\Http\Requests\CampaignBackend\SendMessageRequest;
use App\Jobs\SendSms;
use App\Models\CampaignMessage;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MessageController extends Controller
{
    public function index(Request $request): View
    {
        $campaign = $request->user()->campaign;

        return view('campaign.messages', [
            'campaign' => $campaign,
            'messages' => $campaign->messages()->with('user')->latest()->get(),
            'optedIn' => $campaign->people()->where('sms_updates', true)->count(),
            'everyone' => $campaign->people()->count(),
        ]);
    }

    /**
     * Only people who said yes to campaign news are messaged. Everyone else on
     * the list is counted as excluded so the team can see the rule working.
     */
    public function store(SendMessageRequest $request, AuditLogger $audit): RedirectResponse
    {
        $campaign = $request->user()->campaign;
        $audience = $request->string('audience')->toString();
        $people = $campaign->people()->when($audience !== 'all', fn ($q) => $q->where('centre', $audience));
        $total = (clone $people)->count();
        $body = $request->bodyWithStop($campaign->sms_shortcode);

        $sent = 0;
        (clone $people)->where('sms_updates', true)->each(function ($person) use ($body, &$sent) {
            SendSms::dispatch((string) $person->phone, $body);
            $sent++;
        });

        $message = CampaignMessage::create([
            'campaign_id' => $campaign->id,
            'user_id' => $request->user()->id,
            'audience' => $audience,
            'body' => $body,
            'recipients' => $sent,
            'excluded' => $total - $sent,
        ]);
        $audit->record('campaign.message_sent', $message, null, ['recipients' => $sent]);

        return redirect()->route('campaign.messages')->with('status', "Sent to {$sent} people who opted in. ".($total - $sent).' on the list did not opt in and were left out.');
    }
}
