<x-layout.campaign-site :campaign="$campaign" title="Donate" active="donate">
    <section class="wrap section">
        <h1>Donate by M-Pesa</h1>
        <p class="muted">You will get an M-Pesa prompt on your phone. Enter your PIN to finish. Donations are recorded for the campaign's returns to the Registrar of Political Parties and IEBC.</p>
        <form method="POST" action="{{ route('site.donate.store', $campaign) }}" class="card stack" novalidate>
            @csrf
            <fieldset>
                <legend>Amount in shillings</legend>
                <div class="chips">
                    @foreach ([100, 200, 500, 1000, 2000] as $amount)
                        <label class="chip">
                            <input type="radio" name="amount" value="{{ $amount }}" @checked((int) old('amount', 500) === $amount)>
                            <span>{{ number_format($amount) }}</span>
                        </label>
                    @endforeach
                </div>
                <x-field-error name="amount" />
            </fieldset>
            <div class="field">
                <label for="phone">M-Pesa number</label>
                <input id="phone" name="phone" type="tel" inputmode="tel" autocomplete="tel" value="{{ old('phone') }}" placeholder="0712 345 678" required>
                <x-field-error name="phone" />
            </div>
            <x-turnstile />
            <button class="btn btn-block" type="submit">Send M-Pesa prompt</button>
        </form>
    </section>
</x-layout.campaign-site>
