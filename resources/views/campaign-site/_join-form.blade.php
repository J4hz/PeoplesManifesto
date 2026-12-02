<form method="POST" action="{{ route('site.join.store', $campaign) }}" class="b-panel {{ $light ? 'b-panel-light' : '' }} b-form" novalidate>
    @csrf
    <div class="b-field">
        <label for="join-name">First name</label>
        <input class="b-input" id="join-name" name="name" type="text" autocomplete="given-name" value="{{ old('name') }}" required>
        @error('name')<p class="b-error">{{ $message }}</p>@enderror
    </div>
    <div class="b-field">
        <label for="join-phone">Phone number</label>
        <input class="b-input" id="join-phone" name="phone" type="tel" inputmode="tel" autocomplete="tel" placeholder="07XX XXX XXX" value="{{ old('phone') }}" required>
        @error('phone')<p class="b-error">{{ $message }}</p>@enderror
    </div>
    <div class="b-field">
        <label for="join-centre">Your polling centre</label>
        <select class="b-input" id="join-centre" name="centre" required>
            <option value="">Choose one</option>
            @foreach ($campaign->centres() as $centre)
                <option value="{{ $centre }}" @selected(old('centre') === $centre)>{{ $centre }}</option>
            @endforeach
        </select>
        @error('centre')<p class="b-error">{{ $message }}</p>@enderror
    </div>
    <label class="b-consent"><input type="checkbox" name="volunteer" value="1" @checked(old('volunteer'))><span>I can volunteer<small>Door to door, issue groups or polling agent.</small></span></label>
    <label class="b-consent"><input type="checkbox" name="sms_updates" value="1" @checked(old('sms_updates'))><span>Send me campaign news by SMS<small>About two a week. Text STOP to {{ $campaign->sms_shortcode }} at any time.</small></span></label>
    <x-turnstile />
    <button class="b-btn {{ $light ? '' : 'b-btn-light' }} b-btn-block" type="submit">Join the campaign</button>
</form>
