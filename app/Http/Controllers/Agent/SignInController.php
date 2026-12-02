<?php

namespace App\Http\Controllers\Agent;

use App\Campaign\AgentCodes;
use App\Http\Controllers\Controller;
use App\Http\Requests\Agent\AgentCodeRequest;
use App\Http\Requests\Agent\AgentPhoneRequest;
use App\Models\Agent;
use App\Services\IdentityHasher;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Agents sign in with the number the campaign registered for them and a code
 * sent by SMS. An unknown number gets the same answer as a known one, so the
 * page cannot be used to find out who the agents are.
 */
class SignInController extends Controller
{
    public function create(): View
    {
        return view('agent.sign-in');
    }

    public function store(AgentPhoneRequest $request, AgentCodes $codes, IdentityHasher $hasher): RedirectResponse
    {
        $agent = Agent::where('phone_hash', $hasher->phone($request->phone()))->first();
        $code = $agent ? $codes->issue($agent) : null;

        $request->session()->put('agent_sign_in', ['agent_id' => $agent?->id, 'phone_end' => substr($request->phone(), -3)]);
        if ($code && config('civic.demo.enabled')) {
            $request->session()->flash('demo_code', $code);
        }

        return redirect()->route('agent.sign-in.code');
    }

    public function codeForm(Request $request): View|RedirectResponse
    {
        if (! $request->session()->has('agent_sign_in')) {
            return redirect()->route('agent.sign-in');
        }

        return view('agent.code', [
            'phoneEnd' => $request->session()->get('agent_sign_in.phone_end'),
            'demoCode' => $request->session()->get('demo_code'),
        ]);
    }

    public function verify(AgentCodeRequest $request, AgentCodes $codes): RedirectResponse
    {
        $agentId = $request->session()->get('agent_sign_in.agent_id');
        $agent = $agentId ? Agent::find($agentId) : null;

        if ($agent === null || ! $codes->check($agent, $request->string('code')->toString())) {
            return back()->withErrors(['code' => 'That code is not right or has expired. Ask for a new one.']);
        }

        $request->session()->forget('agent_sign_in');
        Auth::guard('agent')->login($agent, true);
        $request->session()->regenerate();

        return redirect()->intended(route($agent->isTally() ? 'agent.tally' : 'agent.home'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('agent')->logout();
        $request->session()->regenerateToken();

        return redirect()->route('agent.sign-in');
    }
}
