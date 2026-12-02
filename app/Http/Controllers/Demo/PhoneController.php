<?php

namespace App\Http\Controllers\Demo;

use App\Campaign\SmsConversation;
use App\Campaign\UssdMenu;
use App\Http\Controllers\Controller;
use App\Http\Requests\Demo\PhoneRequest;
use App\Models\Campaign;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

/**
 * A phone on the screen, for showing the USSD menu and SMS replies without a
 * real short code. It calls the same classes the Africa's Talking callbacks use.
 */
class PhoneController extends Controller
{
    public function show(): View
    {
        return view('demo.phone', ['campaign' => Campaign::where('slug', 'amina-wekesa')->firstOrFail()]);
    }

    public function ussd(PhoneRequest $request, UssdMenu $menu): JsonResponse
    {
        $campaign = Campaign::where('slug', 'amina-wekesa')->firstOrFail();

        return response()->json(['reply' => $menu->handle($campaign, $request->phone(), $request->string('text')->toString())]);
    }

    public function sms(PhoneRequest $request, SmsConversation $conversation): JsonResponse
    {
        $campaign = Campaign::where('slug', 'amina-wekesa')->firstOrFail();

        return response()->json(['reply' => $conversation->handle($campaign, $request->phone(), $request->string('text')->toString())]);
    }
}
