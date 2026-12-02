<x-layout.campaign-site :campaign="$campaign" title="People's Manifesto" active="raise">
    <section class="wrap section">
        <h1>People's Manifesto</h1>
        <p class="muted">Tell Amina what needs fixing where you live. You do not need to give your name or number.</p>

        <form method="POST" action="{{ route('site.raise.store', $campaign) }}" class="card stack" novalidate>
            @csrf
            <fieldset>
                <legend>What is it about?</legend>
                <div class="chips">
                    @foreach (config('civic.categories') as $category)
                        <label class="chip">
                            <input type="radio" name="category" value="{{ $category }}" @checked(old('category', 'water') === $category)>
                            <span>{{ __('civic.category.'.$category) }}</span>
                        </label>
                    @endforeach
                </div>
                <x-field-error name="category" />
            </fieldset>

            <div class="field">
                <label for="centre">Nearest polling centre <span class="muted">(optional)</span></label>
                <select id="centre" name="centre">
                    <option value="">Choose one</option>
                    @foreach ($campaign->centres() as $centre)
                        <option value="{{ $centre }}" @selected(old('centre') === $centre)>{{ $centre }}</option>
                    @endforeach
                </select>
                <x-field-error name="centre" />
            </div>

            <div class="field">
                <label for="body">Describe the problem</label>
                <textarea id="body" name="body" rows="5" maxlength="1000" required @error('body') aria-invalid="true" aria-describedby="body-error" @enderror>{{ old('body') }}</textarea>
                <p class="hint">English, Kiswahili or Sheng are all fine. Please do not include other people's names.</p>
                <x-field-error name="body" />
            </div>

            <fieldset>
                <legend>What you agree to <span class="muted">(each one is optional)</span></legend>
                <label class="consent-box checkbox">
                    <input type="checkbox" name="office_follow_up" value="1" @checked(old('office_follow_up'))>
                    <span>If Amina wins, her office may contact me about this issue on the number below. <span class="muted small">Your number is passed to the office only if you tick this.</span></span>
                </label>
                <label class="consent-box checkbox">
                    <input type="checkbox" name="join_group" value="1" @checked(old('join_group'))>
                    <span>Add me to a WhatsApp group of residents on this issue. <span class="muted small">Other members will see your number.</span></span>
                </label>
                <label class="consent-box checkbox">
                    <input type="checkbox" name="sms_updates" value="1" @checked(old('sms_updates'))>
                    <span>Send me campaign news by SMS, about two a week. <span class="muted small">Text STOP to {{ $campaign->sms_shortcode }} at any time.</span></span>
                </label>
            </fieldset>

            <div class="field">
                <label for="phone">Phone number <span class="muted">(only if you ticked a box)</span></label>
                <input id="phone" name="phone" type="tel" inputmode="tel" autocomplete="tel" value="{{ old('phone') }}" placeholder="0712 345 678" @error('phone') aria-invalid="true" aria-describedby="phone-error" @enderror>
                <x-field-error name="phone" />
            </div>

            <x-turnstile />
            <button class="btn btn-block" type="submit">Send to Amina</button>
            <p class="small muted">Read <a href="{{ route('site.privacy', $campaign) }}">how we use your information</a>.</p>
        </form>
    </section>
</x-layout.campaign-site>
