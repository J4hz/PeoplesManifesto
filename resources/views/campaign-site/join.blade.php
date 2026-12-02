@php $first = Str::before($campaign->candidate_name, ' '); @endphp
<x-layout.campaign-site :campaign="$campaign" title="Join" active="join">
    <section class="b-wrap b-page-head">
        <h1 class="b-display b-page-title" lang="sw">Tembea na {{ $first }}.</h1>
        <p class="b-lead">Supporters and volunteers are organised by polling centre. A volunteer near you may call to say hello.</p>
    </section>
    <section class="b-wrap b-grid-form">
        @include('campaign-site._join-form', ['campaign' => $campaign, 'light' => true])
        <aside class="b-panel">
            <h2 class="b-title-sm">Ways to help</h2>
            <ol class="b-steps">
                <li>Knock on doors in your polling centre</li>
                <li>Moderate a WhatsApp group on an issue you care about</li>
                <li>Stand as a polling agent on {{ $campaign->election_on->format('j F Y') }}</li>
            </ol>
            <p class="b-body">No smartphone? Text JOIN and your name to {{ $campaign->sms_shortcode }}.</p>
        </aside>
    </section>
</x-layout.campaign-site>
