<x-layout.agent title="Sign in">
    <section class="card stack">
        <h1>Agent sign-in</h1>
        <p>Use the number the campaign registered for you. We will send a code by SMS.</p>
        @if (config('civic.demo.enabled'))
            <div class="notice notice-warn small">Demo numbers: 0700 000 110 is the station agent for Bondeni Secondary School, stream 2, with no form sent yet. 0700 000 101 to 109 are the other stations. 0700 000 121 is a tally-centre agent.</div>
        @endif
        <form method="POST" action="{{ route('agent.sign-in') }}" class="stack" novalidate>
            @csrf
            <div class="field">
                <label for="phone">Phone number</label>
                <input id="phone" name="phone" type="tel" inputmode="tel" autocomplete="tel" value="{{ old('phone') }}" placeholder="0712 345 678" required>
                <x-field-error name="phone" />
            </div>
            <button class="btn btn-block" type="submit">Send code</button>
        </form>
        <p class="small muted">Nothing to install. Add this page to your home screen before polling day.</p>
    </section>
</x-layout.agent>
