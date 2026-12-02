<?php

namespace App\Http\Controllers\Webhooks;

use App\Http\Controllers\Controller;
use App\Payments\PaystackEvents;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Paystack signs each event with the secret key. Anything unsigned is refused
 * before the body is read as JSON.
 */
class PaystackController extends Controller
{
    public function __invoke(Request $request, PaystackEvents $events): Response
    {
        $body = $request->getContent();

        if (! PaystackEvents::signatureIsValid($body, $request->header('x-paystack-signature'), config('services.paystack.secret_key'))) {
            return response('', 401);
        }

        $event = json_decode($body, true);
        if (is_array($event)) {
            $events->handle($event);
        }

        return response('', 200);
    }
}
