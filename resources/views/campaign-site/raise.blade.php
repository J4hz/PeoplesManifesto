@php $first = Str::before($campaign->candidate_name, ' '); @endphp
<x-layout.campaign-site :campaign="$campaign" title="People's Manifesto" active="raise">
    <section class="b-wrap b-page-head">
        <p class="b-sw" lang="sw">Manifesto ya Wananchi</p>
        <h1 class="b-display b-page-title">Tell {{ $first }} what to fix first.</h1>
        <p class="b-lead">Tell {{ $first }} what needs fixing where you live. You do not need to give your name or number.</p>
    </section>

    <section class="b-wrap b-grid-form">
        <form method="POST" action="{{ route('site.raise.store', $campaign) }}" class="b-panel b-panel-light b-form" novalidate>
            @csrf
            <fieldset>
                <legend class="b-legend">What is it about?</legend>
                <div class="b-topics">
                    @foreach (config('civic.categories') as $category)
                        <label class="b-topic">
                            <input type="radio" name="category" value="{{ $category }}" @checked(old('category', 'water') === $category)>
                            <span>{{ __('civic.category.'.$category) }}</span>
                        </label>
                    @endforeach
                </div>
                @error('category')<p class="b-error">{{ $message }}</p>@enderror
            </fieldset>

            <div class="b-field">
                <label for="centre">Nearest polling centre <span class="b-hint">(optional)</span></label>
                <select class="b-input" id="centre" name="centre">
                    <option value="">Choose one</option>
                    @foreach ($campaign->centres() as $centre)
                        <option value="{{ $centre }}" @selected(old('centre') === $centre)>{{ $centre }}</option>
                    @endforeach
                </select>
                @error('centre')<p class="b-error">{{ $message }}</p>@enderror
            </div>

            <div class="b-field">
                <label for="body">Describe the problem</label>
                <textarea class="b-input" id="body" name="body" maxlength="1000" required @error('body') aria-invalid="true" aria-describedby="body-error" @enderror>{{ old('body') }}</textarea>
                <p class="b-hint">English, Kiswahili or Sheng are all fine. Please leave out other people's names.</p>
                @error('body')<p class="b-error" id="body-error">{{ $message }}</p>@enderror
            </div>

            <fieldset class="b-form">
                <legend class="b-legend">What you agree to. Each one is optional.</legend>
                <label class="b-consent"><input type="checkbox" name="office_follow_up" value="1" @checked(old('office_follow_up'))><span>If {{ $first }} wins, her office may contact me about this issue<small>Your number goes to the office only if you tick this.</small></span></label>
                <label class="b-consent"><input type="checkbox" name="join_group" value="1" @checked(old('join_group'))><span>Add me to a WhatsApp group of residents on this issue<small>Other members will see your number.</small></span></label>
                <label class="b-consent"><input type="checkbox" name="sms_updates" value="1" @checked(old('sms_updates'))><span>Send me campaign news by SMS<small>About two a week. Text STOP to {{ $campaign->sms_shortcode }} at any time.</small></span></label>
            </fieldset>

            <div class="b-field">
                <label for="phone">Phone number <span class="b-hint">(only if you ticked a box)</span></label>
                <input class="b-input" id="phone" name="phone" type="tel" inputmode="tel" autocomplete="tel" value="{{ old('phone') }}" placeholder="07XX XXX XXX" @error('phone') aria-invalid="true" aria-describedby="phone-error" @enderror>
                @error('phone')<p class="b-error" id="phone-error">{{ $message }}</p>@enderror
            </div>

            <x-turnstile />
            <button class="b-btn b-btn-block" type="submit">Send to {{ $first }}</button>
            <p class="b-hint">Read <a href="{{ route('site.privacy', $campaign) }}">how we use your information</a>.</p>
        </form>

        <aside class="b-form">
            <div class="b-panel">
                <h2 class="b-title-sm">No smartphone?</h2>
                <p class="b-body">Text <strong>{{ $campaign->sms_keyword }}</strong> and your issue to <strong>{{ $campaign->sms_shortcode }}</strong>, or dial <strong>{{ $campaign->ussd_code }}</strong> and choose Raise an issue.</p>
            </div>
            <div class="b-office-card">
                <h2 class="b-title-sm">What happens next</h2>
                <ol class="b-steps">
                    <li>Your issue is counted with your neighbours'.</li>
                    <li>The most raised topics become the agenda.</li>
                    <li>If you agreed, {{ $first }}'s office carries your issue over after the election and updates you.</li>
                </ol>
            </div>
        </aside>
    </section>
</x-layout.campaign-site>
