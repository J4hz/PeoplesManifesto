<x-layout.campaign-site :campaign="$campaign" title="About" active="about">
    <section class="wrap wrap-page section split split-wide-left">
        <div class="flow">
            <h1 class="display">About {{ $campaign->candidate_name }}</h1>
            <p class="lede">{{ $campaign->about }}</p>
            <div class="row">
                <a class="btn" href="{{ route('site.join', $campaign) }}">Join the campaign</a>
                <a class="btn btn-quiet" href="{{ route('site.agenda', $campaign) }}">Read the agenda</a>
            </div>
        </div>
        <div class="card card-col">
            <span class="monogram monogram-green monogram-lg">AW</span>
            <p class="small muted">Sample candidate for the demo. A real campaign puts the candidate's photo here.</p>
            <dl class="facts">
                <dt>Seat</dt><dd>{{ $campaign->officeLabel() }}</dd>
                <dt>Ward</dt><dd>{{ $campaign->area_name }}</dd>
                <dt>Polling day</dt><dd>{{ $campaign->election_on->format('l j F Y') }}</dd>
                <dt>Polling centres</dt><dd>{{ count($campaign->centres()) }}</dd>
            </dl>
        </div>
    </section>
</x-layout.campaign-site>
