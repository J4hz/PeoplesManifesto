<x-layout.office-site :campaign="$campaign" :leader="$leader">
    <section class="wrap wrap-page section split split-wide-left">
        <div class="flow">
            <span class="kicker">Ward office, {{ $campaign->area_name }}</span>
            <h1 class="display">What we promised, what is done, and what you are raising now.</h1>
            <p class="lede">Every issue residents raise is grouped, ranked and answered here in public. When we mark something done, the residents who raised it say whether it was really fixed.</p>
            <div class="row">
                <a class="btn" href="{{ auth('citizen')->check() ? route('home') : route('citizen.sign-in') }}">Raise an issue</a>
                <a class="btn btn-quiet" href="{{ route('office.issues', $campaign) }}">See ward issues</a>
            </div>
        </div>
        <div class="card card-flush">
            <div class="card-head"><h2>Most raised right now</h2><a href="{{ route('office.issues', $campaign) }}">All</a></div>
            <ol class="list-rows list-plain">
                @forelse ($issues as $i => $cluster)
                    <li>
                        <span class="num-badge">{{ $i + 1 }}</span>
                        <span class="grow">
                            <a href="{{ route('clusters.show', $cluster) }}"><strong>{{ $cluster->title }}</strong></a>
                            <span class="small muted">{{ trans_choice('civic.residents_count', $cluster->resident_count, ['count' => $cluster->resident_count]) }}</span>
                        </span>
                        <x-status-pill :status="$cluster->status" />
                    </li>
                @empty
                    <li class="muted">No open issues.</li>
                @endforelse
            </ol>
        </div>
    </section>

    <section class="wrap wrap-page">
        <div class="stats">
            <x-stat-tile :value="$stats['promises_done'].' of '.count($campaign->agenda)" label="Promises done" />
            <x-stat-tile :value="$stats['open']" label="Ward issues open" />
            <x-stat-tile :value="$stats['done']" label="Marked done" />
            <x-stat-tile :value="$record['average_stars'] !== null ? $record['average_stars'].' of 5' : 'None yet'" label="Residents' rating of fixes" />
        </div>
    </section>

    <section class="wrap wrap-page section">
        <h2 class="h-section">Promises</h2>
        <p class="section-lead">The campaign agenda, written from what residents raised, with where each one stands.</p>
        <div class="grid-auto">
            @foreach ($campaign->agenda as $item)
                @include('office-site._promise', ['item' => $item])
            @endforeach
        </div>
    </section>
</x-layout.office-site>
