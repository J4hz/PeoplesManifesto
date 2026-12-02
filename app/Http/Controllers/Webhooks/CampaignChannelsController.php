<?php

namespace App\Http\Controllers\Webhooks;

use App\Campaign\SmsConversation;
use App\Campaign\UssdMenu;
use App\Http\Controllers\Controller;
use App\Http\Requests\Webhooks\InboundSmsRequest;
use App\Http\Requests\Webhooks\UssdRequest;
use App\Jobs\SendSms;
use App\Models\Campaign;
use App\Support\PhoneNumber;
use Illuminate\Http\Response;

/**
 * Africa's Talking callbacks for a campaign's own USSD code and SMS short code.
 * The campaign is found from the code that was dialled or texted.
 */
class CampaignChannelsController extends Controller
{
    public function ussd(UssdRequest $request, UssdMenu $menu): Response
    {
        $campaign = Campaign::where('ussd_code', $request->validated('serviceCode'))->first();
        $phone = PhoneNumber::normalise($request->validated('phoneNumber'));

        $reply = $campaign && $phone
            ? $menu->handle($campaign, $phone, (string) $request->validated('text'))
            : 'END This service is not available.';

        return response($reply, 200, ['Content-Type' => 'text/plain']);
    }

    public function sms(InboundSmsRequest $request, SmsConversation $conversation): Response
    {
        $campaign = Campaign::where('sms_shortcode', (string) $request->validated('to'))->first();
        $phone = PhoneNumber::normalise($request->validated('from'));

        if ($campaign && $phone) {
            $reply = $conversation->handle($campaign, $phone, (string) $request->validated('text'));
            if ($reply !== null) {
                SendSms::dispatch($phone, $reply);
            }
        }

        return response('', 200);
    }
}
