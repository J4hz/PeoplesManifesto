<x-layout.campaign-site :campaign="$campaign" title="Join" active="join">
    <section class="wrap section">
        <h1>Join the campaign</h1>
        <p class="muted">Supporters and volunteers are organised by polling centre. A volunteer near you may call to say hello.</p>
        <form method="POST" action="{{ route('site.join.store', $campaign) }}" class="card stack" novalidate>
            @csrf
            <div class="field">
                <label for="name">First name</label>
                <input id="name" name="name" type="text" autocomplete="given-name" value="{{ old('name') }}" required>
                <x-field-error name="name" />
            </div>
            <div class="field">
                <label for="phone">Phone number</label>
                <input id="phone" name="phone" type="tel" inputmode="tel" autocomplete="tel" value="{{ old('phone') }}" placeholder="0712 345 678" required>
                <x-field-error name="phone" />
            </div>
            <div class="field">
                <label for="centre">Your polling centre</label>
                <select id="centre" name="centre" required>
                    <option value="">Choose one</option>
                    @foreach ($campaign->centres() as $centre)
                        <option value="{{ $centre }}" @selected(old('centre') === $centre)>{{ $centre }}</option>
                    @endforeach
                </select>
                <x-field-error name="centre" />
            </div>
            <label class="consent-box checkbox">
                <input type="checkbox" name="volunteer" value="1" @checked(old('volunteer'))>
                <span>I can volunteer, for example door to door or as a polling agent.</span>
            </label>
            <label class="consent-box checkbox">
                <input type="checkbox" name="sms_updates" value="1" @checked(old('sms_updates'))>
                <span>Send me campaign news by SMS, about two a week. <span class="muted small">Text STOP to {{ $campaign->sms_shortcode }} at any time.</span></span>
            </label>
            <x-turnstile />
            <button class="btn btn-block" type="submit">Join</button>
        </form>
    </section>
</x-layout.campaign-site>
