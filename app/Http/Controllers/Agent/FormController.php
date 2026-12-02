<?php

namespace App\Http\Controllers\Agent;

use App\Campaign\Verification;
use App\Http\Controllers\Controller;
use App\Http\Requests\Agent\SubmitFormRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FormController extends Controller
{
    public function create(Request $request): View
    {
        $agent = $request->user('agent');
        abort_if($agent->station === null, 404);

        return view('agent.form', [
            'agent' => $agent,
            'station' => $agent->station,
            'campaign' => $agent->campaign,
            'candidates' => $agent->campaign->candidates,
        ]);
    }

    /**
     * Answers JSON when the offline queue in the page sends a saved form.
     */
    public function store(SubmitFormRequest $request, Verification $verification): RedirectResponse|JsonResponse
    {
        $agent = $request->user('agent');
        [$lat, $lng] = $request->position($agent->station);

        $form = $verification->submit($agent, $request->figures(), $request->file('photo'), $lat, $lng);

        if ($request->expectsJson()) {
            return response()->json(['id' => $form->id, 'status' => $form->status]);
        }

        return redirect()->route('agent.home')->with('status', 'Form received. It goes to the verification room now. You will be paid by M-Pesa once it is verified.');
    }
}
