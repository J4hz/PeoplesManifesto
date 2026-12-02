<x-layout.staff title="Campaign overview" active="c-overview">
    <div class="page-head">
        <h1>{{ $campaign->candidate_name }} for {{ config('campaign.offices.'.$campaign->office_type.'.short') }}</h1>
        <p>{{ $campaign->area_name }}. Polling day {{ $campaign->election_on->format('l j F Y') }}, {{ $stats['days'] }} days away.</p>
    </div>

    <div class="stats">
        <x-stat-tile :value="number_format($stats['issues'])" label="Issues raised" />
        <x-stat-tile :value="number_format($stats['supporters'])" label="Supporters and volunteers" />
        <x-stat-tile :value="number_format($stats['sms'])" label="Opted in to campaign SMS" />
        <x-stat-tile :value="$stats['agents'].' of '.$stats['stations']" label="Stations with an agent" />
    </div>

    <section class="card card-flush">
        <div class="card-head">
            <h2>What residents raise most</h2>
            <a href="{{ route('campaign.issues') }}">All issues</a>
        </div>
        <div class="table-wrap">
            <table>
                <thead><tr><th scope="col">Rank</th><th scope="col">Topic</th><th scope="col" class="num">Issues</th><th scope="col">Raised most at</th></tr></thead>
                <tbody>
                    @foreach ($topics as $i => $topic)
                        <tr>
                            <td>{{ $i + 1 }}</td>
                            <th scope="row"><a href="{{ route('campaign.issues', ['category' => $topic['category']]) }}">{{ __('civic.category.'.$topic['category']) }}</a></th>
                            <td class="num">{{ $topic['total'] }}</td>
                            <td class="muted">{{ implode(', ', $topic['centres']) ?: 'No centre given' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

    <div class="grid-2">
        <section class="card stack">
            <h2>Latest issues</h2>
            @foreach ($recent as $issue)
                <div>
                    <p class="issue-quote">{{ $issue->body }}</p>
                    <p class="small muted">{{ __('civic.category.'.$issue->category) }} &middot; {{ $issue->centre ?? 'No centre' }} &middot; {{ strtoupper($issue->channel) }} &middot; {{ $issue->created_at->diffForHumans() }}</p>
                </div>
            @endforeach
        </section>
        <section class="card stack">
            <h2>This week</h2>
            <ul class="checklist">
                <li>{{ $stats['volunteers'] }} volunteers to place as polling agents</li>
                <li>{{ number_format($stats['group_members']) }} residents in issue groups</li>
                <li><a href="{{ route('campaign.messages') }}">Send an SMS</a> to the {{ $stats['sms'] }} who opted in</li>
                <li><a href="{{ route('site.home', $campaign) }}">Open the public site</a></li>
            </ul>
        </section>
    </div>
</x-layout.staff>
