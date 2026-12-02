<x-layout.agent title="Enter code">
    <section class="card stack">
        <h1>Enter the code</h1>
        <p>If the number ending {{ $phoneEnd }} is registered as an agent, a 6 digit code is on its way.</p>
        @if ($demoCode)
            <div class="notice notice-warn">Demo site: your code is {{ $demoCode }}. On the live site it arrives by SMS.</div>
        @endif
        <form method="POST" action="{{ route('agent.sign-in.code') }}" class="stack" novalidate>
            @csrf
            <div class="field">
                <label for="code">Code</label>
                <input id="code" name="code" type="text" inputmode="numeric" autocomplete="one-time-code" maxlength="6" required>
                <x-field-error name="code" />
            </div>
            <button class="btn btn-block" type="submit">Sign in</button>
        </form>
        <p class="small"><a href="{{ route('agent.sign-in') }}">Use a different number</a></p>
    </section>
</x-layout.agent>
