<x-layout.agent title="Today">
    <section class="stack">
        <div>
            <h1>Habari {{ Str::before($agent->name, ' ') }}</h1>
            @if ($station)
                <p class="muted">{{ $station->label() }} &middot; {{ $station->code }} &middot; {{ $station->registered_voters }} registered voters</p>
            @else
                <p class="muted">You have not been assigned a station yet. Call your coordinator.</p>
            @endif
        </div>

        <div class="agent-status" aria-label="Today's steps">
            <div @class(['done' => $agent->checked_in_at])>1. Check in</div>
            <div @class(['done' => $form])>2. Send form</div>
            <div @class(['done' => $form?->payout?->status === 'paid'])>3. Paid</div>
        </div>
    </section>

    @if ($station)
        <section class="card stack">
            <h2>Check in</h2>
            @if ($agent->checked_in_at)
                <p>
                    Checked in at {{ $agent->checked_in_at->format('H:i') }}
                    @if ($agent->check_in_distance_m !== null)
                        <span class="muted">, {{ $agent->check_in_distance_m }} m from the station</span>
                    @endif
                </p>
            @else
                <form method="POST" action="{{ route('agent.check-in') }}" class="stack" x-data="locate">
                    @csrf
                    @include('agent._location')
                    <button class="btn btn-block" type="submit">I am at the station</button>
                </form>
            @endif
        </section>

        <section class="card stack">
            <h2>Results form</h2>
            @if ($form)
                <p>Sent at {{ $form->photo_taken_at->format('H:i') }}. <x-campaign-status :status="$form->status" /></p>
                @if ($form->payout)
                    <p>Payment: <x-campaign-status :status="$form->payout->status" /></p>
                @endif
                @if ($form->status !== 'verified')
                    <a class="btn btn-quiet btn-block" href="{{ route('agent.form') }}">Send a new photo</a>
                @endif
            @else
                <p class="muted">After counting, when the presiding officer has signed the {{ $agent->campaign->formName() }}, photograph it and enter the figures.</p>
                <a class="btn btn-block" href="{{ route('agent.form') }}"><x-icon name="camera" /> Photograph the form</a>
            @endif
            <p class="small muted queue-note" data-queue-note hidden></p>
        </section>

        <section class="card stack">
            <h2>Report an incident</h2>
            <form method="POST" action="{{ route('agent.incidents.store') }}" class="stack" novalidate>
                @csrf
                <div class="field">
                    <label for="type">What happened</label>
                    <select id="type" name="type">
                        @foreach (config('campaign.incident_types') as $key => $label)
                            <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label for="note">Details <span class="muted">(optional)</span></label>
                    <textarea id="note" name="note" rows="2" maxlength="500"></textarea>
                </div>
                <button class="btn btn-quiet btn-block" type="submit">Send to the campaign</button>
            </form>
            @foreach ($incidents as $incident)
                <p class="small muted">{{ $incident->created_at->format('H:i') }} &middot; {{ config('campaign.incident_types.'.$incident->type) }}</p>
            @endforeach
        </section>
    @endif
</x-layout.agent>
