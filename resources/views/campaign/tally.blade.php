<x-layout.staff title="Live tally" active="c-tally">
    <div class="page-head">
        <h1>Live tally</h1>
        <p>Verified forms only. {{ $tally['verified'] }} of {{ $tally['stations'] }} stations verified, {{ $tally['review'] }} in review, {{ $tally['missing'] }} not in yet.</p>
    </div>

    <div class="stats">
        <x-stat-tile :value="$tally['verified'].' of '.$tally['stations']" label="Stations verified" />
        <x-stat-tile :value="number_format($tally['cast'])" label="Votes cast at verified stations" />
        <x-stat-tile :value="number_format($tally['rejected'])" label="Rejected ballots" />
        <x-stat-tile :value="$tally['registered'] ? round(100 * $tally['cast'] / $tally['registered']).'%' : '0%'" label="Turnout so far, of all registered" />
    </div>

    <section class="card stack">
        <h2>Results from verified forms</h2>
        @foreach ($tally['candidates'] as $row)
            <div class="result-row">
                <div class="row row-between"><strong>{{ $row['name'] }}</strong><span class="num">{{ number_format($row['votes']) }} &middot; {{ $row['share'] }}%</span></div>
                <progress class="bar {{ $row['ours'] ? 'bar-ours' : '' }}" max="100" value="{{ $row['share'] }}">{{ $row['share'] }}%</progress>
            </div>
        @endforeach
    </section>

    <section class="card card-flush">
        <div class="card-head">
            <h2>Stations, and the IEBC tally centre read-out</h2>
            <span class="small muted">Open a station for its evidence pack</span>
        </div>
        <div class="table-wrap">
            <table>
                <thead><tr><th scope="col">Station</th><th scope="col">Our form</th><th scope="col">Tally centre read-out</th><th scope="col"></th></tr></thead>
                <tbody>
                    @foreach ($stations as $station)
                        @php $form = $station->forms->sortByDesc('id')->first(); $readout = $station->readouts->sortByDesc('id')->first(); @endphp
                        <tr>
                            <th scope="row">{{ $station->label() }}</th>
                            <td>@if ($form)<x-campaign-status :status="$form->status" />@else<span class="muted">Not in</span>@endif</td>
                            <td>
                                @if ($readout)
                                    <x-campaign-status :status="$readout->outcome" />
                                    @if ($readout->objection_note)<br><span class="small">{{ $readout->objection_note }}</span>@endif
                                @else
                                    <span class="muted">Not read out yet</span>
                                @endif
                            </td>
                            <td><a href="{{ route('campaign.evidence', $station) }}">Evidence</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
</x-layout.staff>
