@php $first = Str::before($campaign->candidate_name, ' '); @endphp
<x-layout.campaign-site :campaign="$campaign" title="Donate" active="donate">
    <section class="b-wrap b-page-head">
        <h1 class="b-display b-page-title">Back {{ $first }} with M-Pesa.</h1>
        <p class="b-lead">You will get an M-Pesa prompt on your phone. Enter your PIN to finish.</p>
    </section>
    <section class="b-wrap b-grid-form">
        <form method="POST" action="{{ route('site.donate.store', $campaign) }}" class="b-panel b-panel-light b-form" novalidate>
            @csrf
            <fieldset>
                <legend class="b-legend">Amount in shillings</legend>
                <div class="b-topics">
                    @foreach ([100, 200, 500, 1000, 2000] as $amount)
                        <label class="b-topic">
                            <input type="radio" name="amount" value="{{ $amount }}" @checked((int) old('amount', 500) === $amount)>
                            <span>{{ number_format($amount) }}</span>
                        </label>
                    @endforeach
                </div>
                @error('amount')<p class="b-error">{{ $message }}</p>@enderror
            </fieldset>
            <div class="b-field">
                <label for="phone">M-Pesa number</label>
                <input class="b-input" id="phone" name="phone" type="tel" inputmode="tel" autocomplete="tel" value="{{ old('phone') }}" placeholder="07XX XXX XXX" required>
                @error('phone')<p class="b-error">{{ $message }}</p>@enderror
            </div>
            <x-turnstile />
            <button class="b-btn b-btn-block" type="submit">Send M-Pesa prompt</button>
        </form>
        <aside class="b-panel">
            <h2 class="b-title-sm">Where it goes</h2>
            <p class="b-body">Donations pay for posters, community meetings and polling agents on election day. Every donation is recorded for the campaign's returns to the Registrar of Political Parties and IEBC.</p>
        </aside>
    </section>
</x-layout.campaign-site>
