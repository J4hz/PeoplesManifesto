@php
    $raiseUrl = auth('citizen')->check() ? route('home') : route('citizen.sign-in');
    $done = collect($campaign->agenda)->where('status', 'done')->count();
@endphp
<x-layout.office-site :campaign="$campaign" :leader="$leader">
    <section class="b-wrap b-hero">
        <div class="b-hero-text">
            <p class="b-hero-meta">{{ $leader->name }}, {{ $campaign->officeLabel() }}, {{ $campaign->area_name }}</p>
            <h1 class="b-display b-hero-title" lang="sw">Ahadi ni deni.</h1>
            <p class="b-lead">A promise is a debt. This is where Kijani can see how it is being paid.</p>
            <p class="b-body">Every promise from the campaign is tracked here, and every issue residents raise is ranked and answered in public. When the office marks a fix done, the residents who raised it say whether it really was.</p>
            <div class="b-actions">
                <a class="b-btn" href="{{ $raiseUrl }}">Raise an issue</a>
                <a class="b-btn b-btn-soft" href="{{ route('office.promises', $campaign) }}">See the promises</a>
            </div>
        </div>
        <figure class="b-portrait">
            <x-brand-portrait />
            <div class="b-sticker">
                <span class="b-small b-muted">Promises kept</span>
                <strong>{{ $done }} of {{ count($campaign->agenda) }}</strong>
                <span class="b-small">and the rest tracked below</span>
            </div>
            <figcaption class="b-caption">Illustration. The office puts its own photo here.</figcaption>
        </figure>
    </section>

    <section class="b-pledges" aria-label="The office in numbers">
        <div class="b-wrap b-section-tight-y">
            <div class="b-tally">
                <div><strong>{{ $done }}/{{ count($campaign->agenda) }}</strong>promises kept</div>
                <div><strong>{{ $stats['open'] }}</strong>ward issues open</div>
                <div><strong>{{ $stats['done'] }}</strong>marked fixed</div>
                <div><strong>{{ $record['average_stars'] !== null ? $record['average_stars'].'/5' : 'New' }}</strong>residents' rating of fixes</div>
            </div>
        </div>
    </section>

    <section class="b-section">
        <div class="b-wrap">
            <div class="b-section-head">
                <p class="b-sw" lang="sw">Daftari la ahadi</p>
                <h2 class="b-title">The promise ledger.</h2>
                <p class="b-body">The agenda residents wrote during the campaign, with where each promise stands today.</p>
            </div>
            <ul class="b-ledger">
                @foreach ($campaign->agenda as $item)
                    @include('office-site._promise', ['item' => $item])
                @endforeach
            </ul>
        </div>
    </section>

    <section class="b-section b-section-white">
        <div class="b-wrap b-split">
            <div class="b-hero-text">
                <p class="b-sw" lang="sw">Mnachosema sasa</p>
                <h2 class="b-title">What Kijani is raising now.</h2>
                <p class="b-body">Ranked by how many residents raised each issue, how serious it is and how far it has spread. Open one to see the office's updates.</p>
                <div class="b-office-card">
                    <h3 class="b-title-sm">Ward office</h3>
                    <dl class="b-hours b-board-cta">
                        <dt>Open</dt><dd>Monday to Friday, 8am to 5pm</dd>
                        <dt>SMS</dt><dd>{{ $campaign->sms_keyword }} to {{ $campaign->sms_shortcode }}</dd>
                        <dt>USSD</dt><dd>{{ $campaign->ussd_code }}</dd>
                    </dl>
                </div>
            </div>
            <div>
                @include('office-site._issues', ['issues' => $issues])
                <div class="b-actions b-board-cta"><a class="b-btn" href="{{ route('office.issues', $campaign) }}">All ward issues</a></div>
            </div>
        </div>
    </section>
</x-layout.office-site>
