<x-layout.staff title="SMS to supporters" active="c-messages">
    <div class="page-head">
        <h1>SMS to supporters</h1>
        <p>{{ $optedIn }} of {{ $everyone }} people on the list said yes to campaign SMS. Only they are messaged. Every message ends with how to stop.</p>
    </div>

    <form method="POST" action="{{ route('campaign.messages.store') }}" class="card stack" novalidate>
        @csrf
        <div class="field">
            <label for="audience">Send to</label>
            <select id="audience" name="audience">
                <option value="all">Everyone who opted in</option>
                @foreach ($campaign->centres() as $centre)
                    <option value="{{ $centre }}" @selected(old('audience') === $centre)>Opted in at {{ $centre }}</option>
                @endforeach
            </select>
            <x-field-error name="audience" />
        </div>
        <div class="field">
            <label for="body">Message</label>
            <textarea id="body" name="body" rows="3" maxlength="120" required>{{ old('body') }}</textarea>
            <p class="hint">Up to 120 characters. "Text STOP to {{ $campaign->sms_shortcode }} to stop." is added at the end.</p>
            <x-field-error name="body" />
        </div>
        <div><button class="btn" type="submit">Send SMS</button></div>
    </form>

    <section class="card card-flush">
        <div class="card-head"><h2>Sent</h2></div>
        <div class="table-wrap">
            <table>
                <thead><tr><th scope="col">Message</th><th scope="col">To</th><th scope="col" class="num">Sent</th><th scope="col" class="num">Left out</th><th scope="col">When</th></tr></thead>
                <tbody>
                    @foreach ($messages as $message)
                        <tr>
                            <td>{{ $message->body }}</td>
                            <td>{{ $message->audience === 'all' ? 'Everyone' : $message->audience }}</td>
                            <td class="num">{{ $message->recipients }}</td>
                            <td class="num">{{ $message->excluded }}</td>
                            <td class="nowrap">{{ $message->created_at->format('j M, H:i') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
</x-layout.staff>
