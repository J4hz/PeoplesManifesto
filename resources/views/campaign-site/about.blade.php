@php $first = Str::before($campaign->candidate_name, ' '); @endphp
<x-layout.campaign-site :campaign="$campaign" title="Meet {{ $first }}" active="about">
    <section class="b-wrap b-hero">
        <div class="b-hero-text">
            <p class="b-sw" lang="sw">Mtoto wa Mlimani</p>
            <h1 class="b-display b-page-title">Meet {{ $campaign->candidate_name }}.</h1>
            <p class="b-lead">{{ $campaign->about }}</p>
            <dl class="b-facts">
                <dt>Standing for</dt><dd>{{ $campaign->officeLabel() }}</dd>
                <dt>Ward</dt><dd>{{ $campaign->area_name }}</dd>
                <dt>Polling day</dt><dd>{{ $campaign->election_on->format('l j F Y') }}</dd>
                <dt>Polling centres</dt><dd>{{ count($campaign->centres()) }}</dd>
            </dl>
        </div>
        <figure class="b-portrait">
            <x-brand-portrait />
            <figcaption class="b-caption">Illustration. A campaign puts its own candidate photo here.</figcaption>
        </figure>
    </section>
    <section class="b-band b-section">
        <div class="b-wrap b-split b-split-even">
            <blockquote class="b-quote">"Tell me what needs fixing. Then hold me to it."</blockquote>
            <div class="b-hero-text">
                <p class="b-body">{{ $first }} is asking residents to write the agenda with her. Every issue raised on this site, by SMS or by USSD is counted, and the ones raised most become her commitments.</p>
                <div class="b-actions">
                    <a class="b-btn b-btn-light" href="{{ route('site.raise', $campaign) }}">Raise an issue</a>
                    <a class="b-btn b-btn-light" href="{{ route('site.agenda', $campaign) }}">Read the agenda</a>
                </div>
            </div>
        </div>
    </section>
</x-layout.campaign-site>
