<x-layout.staff :title="'Evidence pack, '.$station->label()" active="c-tally">
    <div class="page-head row row-between">
        <div>
            <h1>Evidence pack</h1>
            <p>{{ $station->label() }}, {{ $campaign->area_name }}. Station code {{ $station->code }}, {{ $station->registered_voters }} registered voters.</p>
        </div>
        <button class="btn btn-quiet no-print" type="button" data-print>Print</button>
    </div>

    @if ($form === null)
        <div class="card"><p class="muted">No form has come in from this station.</p></div>
    @else
        <div class="grid-2">
            <section class="card stack">
                <h2>{{ $campaign->formName() }} photo</h2>
                @if ($form->photo_path)
                    <img class="form-photo" src="{{ route('campaign.verify.photo', $form) }}" alt="Photo of the result form for {{ $station->label() }}">
                @endif
                <dl class="facts small">
                    <dt>Taken</dt><dd>{{ $form->photo_taken_at->format('j M Y, H:i') }}</dd>
                    <dt>By</dt><dd>{{ $form->agent->name }}, station agent</dd>
                    <dt>Location</dt><dd>{{ $form->photo_distance_m !== null ? $form->photo_distance_m.' m from the station' : 'Not shared' }}</dd>
                    <dt>Status</dt><dd><x-campaign-status :status="$form->status" /></dd>
                </dl>
            </section>
            <section class="card stack">
                <h2>Figures</h2>
                <div class="table-wrap">
                    <table class="compare-table">
                        <thead><tr><th scope="col"></th><th scope="col" class="num">Agent</th><th scope="col" class="num">Verifier</th>
                            @foreach ($readouts as $readout)<th scope="col" class="num">Tally centre</th>@endforeach
                        </tr></thead>
                        <tbody>
                            @foreach ($candidates as $c)
                                <tr>
                                    <th scope="row">{{ $c->name }}</th>
                                    <td class="num">{{ $form->agent_figures['candidates'][(string) $c->id] ?? '' }}</td>
                                    <td class="num">{{ $form->verifier_figures['candidates'][(string) $c->id] ?? '' }}</td>
                                    @foreach ($readouts as $readout)
                                        @php $theirs = $readout->figures['candidates'][(string) $c->id] ?? null; $ours = $form->verifier_figures['candidates'][(string) $c->id] ?? null; @endphp
                                        <td class="num {{ $theirs !== $ours ? 'diff' : '' }}">{{ $theirs }}</td>
                                    @endforeach
                                </tr>
                            @endforeach
                            @foreach (['rejected' => 'Rejected', 'total' => 'Total cast'] as $key => $label)
                                <tr>
                                    <th scope="row">{{ $label }}</th>
                                    <td class="num">{{ $form->agent_figures[$key] }}</td>
                                    <td class="num">{{ $form->verifier_figures[$key] ?? '' }}</td>
                                    @foreach ($readouts as $readout)
                                        <td class="num {{ ($readout->figures[$key] ?? null) !== ($form->verifier_figures[$key] ?? null) ? 'diff' : '' }}">{{ $readout->figures[$key] ?? '' }}</td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <h3>Automatic checks</h3>
                @include('campaign._checks', ['checks' => $form->checks])
                @if ($form->flag_reason)
                    <p class="small"><strong>Review note:</strong> {{ $form->flag_reason }}</p>
                @endif
                @foreach ($readouts as $readout)
                    @if ($readout->objection_note)
                        <div class="notice notice-warn"><strong>Objection at the tally centre:</strong> {{ $readout->objection_note }}</div>
                    @endif
                @endforeach
            </section>
        </div>
    @endif

    <section class="card stack">
        <h2>Timeline</h2>
        <ul class="timeline">
            @foreach ($station->agents as $agent)
                @if ($agent->checked_in_at)
                    <li><strong>{{ $agent->checked_in_at->format('H:i') }}</strong> {{ $agent->name }} checked in, {{ $agent->check_in_distance_m }} m from the station</li>
                @endif
            @endforeach
            @foreach ($incidents as $incident)
                <li><strong>{{ $incident->created_at->format('H:i') }}</strong> {{ config('campaign.incident_types.'.$incident->type) }}: {{ $incident->note }}</li>
            @endforeach
            @if ($form)
                <li><strong>{{ $form->photo_taken_at->format('H:i') }}</strong> Form photographed and sent</li>
                @if ($form->verified_at)
                    <li><strong>{{ $form->verified_at->format('H:i') }}</strong> Verified{{ $form->resolver ? ' by supervisor '.$form->resolver->name : '' }}</li>
                @endif
                @if ($form->payout?->confirmed_at)
                    <li><strong>{{ $form->payout->confirmed_at->format('H:i') }}</strong> Agent paid, Paystack reference {{ $form->payout->reference }}</li>
                @endif
            @endif
            @foreach ($readouts as $readout)
                <li><strong>{{ $readout->created_at->format('H:i') }}</strong> Read out at the tally centre, recorded by {{ $readout->agent->name }}</li>
            @endforeach
        </ul>
    </section>
</x-layout.staff>
