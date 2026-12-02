<x-layout.staff title="Stations and agents" active="c-agents">
    <div class="page-head">
        <h1>Stations and agents</h1>
        <p>One agent per station. Check-in records the time and how far the phone was from the station.</p>
    </div>
    <div class="card card-flush table-wrap">
        <table>
            <thead><tr><th scope="col">Station</th><th scope="col">Agent</th><th scope="col">Checked in</th><th scope="col">Form</th><th scope="col">Payment</th></tr></thead>
            <tbody>
                @foreach ($stations as $station)
                    @php $agent = $station->agents->first(); $form = $station->currentForm; @endphp
                    <tr>
                        <th scope="row">{{ $station->label() }}<br><span class="small muted">{{ $station->code }}, {{ $station->registered_voters }} registered</span></th>
                        <td>{{ $agent?->name ?? 'Not assigned' }}<br><span class="small muted">{{ $agent?->maskedPhone() }}</span></td>
                        <td>
                            @if ($agent?->checked_in_at)
                                {{ $agent->checked_in_at->format('H:i') }} <span class="small muted">{{ $agent->check_in_distance_m }} m away</span>
                            @else
                                <span class="muted">Not yet</span>
                            @endif
                        </td>
                        <td>
                            @if ($form && $form->status !== 'replaced')
                                <x-campaign-status :status="$form->status" />
                            @else
                                <span class="muted">Not in</span>
                            @endif
                        </td>
                        <td>
                            @if ($form?->payout)
                                <x-campaign-status :status="$form->payout->status" />
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="grid-2">
        <section class="card stack">
            <h2>Incidents</h2>
            @forelse ($incidents as $incident)
                <div>
                    <strong>{{ config('campaign.incident_types.'.$incident->type) }}</strong>
                    @if ($incident->resolved_at)<span class="pill pill-verified">Resolved</span>@else<span class="pill pill-flagged">Open</span>@endif
                    <p class="small">{{ $incident->note }}</p>
                    <p class="small muted">{{ $incident->station->label() }} &middot; {{ $incident->agent->name }} &middot; {{ $incident->created_at->format('H:i') }}</p>
                </div>
            @empty
                <p class="muted">No incidents reported.</p>
            @endforelse
        </section>
        <section class="card stack">
            <h2>Tally-centre agents</h2>
            @foreach ($tallyAgents as $agent)
                <p>{{ $agent->name }} <span class="small muted">{{ $agent->maskedPhone() }}</span></p>
            @endforeach
            <p class="small muted">They enter each station's figures as read out at the IEBC tally centre. See the <a href="{{ route('campaign.tally') }}">live tally</a> for the comparison.</p>
        </section>
    </div>
</x-layout.staff>
