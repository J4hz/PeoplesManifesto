<?php

namespace App\Http\Controllers\CampaignSite;

use App\Campaign\ConsentRecorder;
use App\Http\Controllers\Controller;
use App\Http\Requests\CampaignSite\JoinRequest;
use App\Models\Campaign;
use App\Models\CampaignConsent;
use App\Models\CampaignPerson;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class JoinController extends Controller
{
    public function create(Campaign $campaign): View
    {
        return view('campaign-site.join', ['campaign' => $campaign]);
    }

    public function store(JoinRequest $request, Campaign $campaign, ConsentRecorder $consents): RedirectResponse
    {
        $role = $request->boolean('volunteer') ? CampaignPerson::ROLE_VOLUNTEER : CampaignPerson::ROLE_SUPPORTER;
        $consents->person($campaign, $request->phone(), 'web', $request->string('name')->toString(), $request->string('centre')->toString(), $role);

        $request->boolean('sms_updates')
            ? $consents->startMessages($campaign, $request->phone(), 'web')
            : $consents->record($campaign, $request->phone(), CampaignConsent::SCOPE_SMS_UPDATES, ConsentRecorder::DECLINED, 'web');

        return redirect()->route('site.join', $campaign)->with('status', 'Karibu. You are on the campaign list. A volunteer near you may call to say hello.');
    }
}
