<x-layout.agent title="Tally centre">
    <section>
        <h1>Tally centre</h1>
        <p class="muted">Choose the station being read out, type the figures as the returning officer reads them, and you will see at once whether they match our verified form.</p>
    </section>

    @if ($station)
        <form method="POST" action="{{ route('agent.tally.store') }}" class="card stack" novalidate>
            @csrf
            <input type="hidden" name="station_id" value="{{ $station->id }}">
            <h2>{{ $station->label() }}</h2>
            @include('campaign._figures', ['candidates' => $candidates, 'values' => null])
            <div class="field">
                <label for="objection_note">Objection raised <span class="muted">(if any)</span></label>
                <textarea id="objection_note" name="objection_note" rows="2" maxlength="500"></textarea>
            </div>
            <button class="btn btn-block" type="submit">Save and compare</button>
            <a class="btn btn-quiet btn-block" href="{{ route('agent.tally') }}">Choose another station</a>
        </form>
    @else
        <section class="card card-flush">
            <ul class="list-rows list-plain">
                @foreach ($stations as $s)
                    @php $last = $s->readouts->first(); @endphp
                    <li>
                        <span class="grow"><strong>{{ $s->label() }}</strong><span class="small muted">{{ $s->code }}</span></span>
                        @if ($last)<x-campaign-status :status="$last->outcome" />@endif
                        <a class="btn btn-quiet btn-small" href="{{ route('agent.tally', ['station' => $s->id]) }}">{{ $last ? 'Again' : 'Enter' }}</a>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif
</x-layout.agent>
