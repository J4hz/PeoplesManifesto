@php
    $first = Str::before($campaign->candidate_name, ' ');
    $top = $raised->keys()->first();
@endphp
<x-layout.campaign-site :campaign="$campaign">
    <section class="b-wrap b-hero">
        <div class="b-hero-text">
            <p class="b-hero-meta">{{ $campaign->candidate_name }} for {{ $campaign->officeLabel() }}, {{ $campaign->area_name }}</p>
            <h1 class="b-display b-hero-title" lang="sw">Maji kwa kila boma. Sauti kwa kila mtaa.</h1>
            <p class="b-lead">Water for every home, and a voice for every street. This agenda was written from what Kijani told us.</p>
            <p class="b-body">Tell {{ $first }} what needs fixing where you live. Every issue is counted, the most raised become the agenda, and after the election you can follow each promise in public.</p>
            <div class="b-actions">
                <a class="b-btn" href="{{ route('site.raise', $campaign) }}">Raise an issue</a>
                <a class="b-btn b-btn-soft" href="{{ route('site.join', $campaign) }}">Walk with {{ $first }}</a>
            </div>
            <div class="b-figures">
                <div class="b-figure"><strong>{{ number_format($total) }}</strong><span>issues raised by residents</span></div>
                <div class="b-figure"><strong>{{ number_format($supporters) }}</strong><span>supporters and volunteers</span></div>
                <div class="b-figure"><strong>{{ count($campaign->centres()) }}</strong><span>polling centres</span></div>
            </div>
        </div>

        <figure class="b-portrait">
            <x-brand-portrait />
            @if ($top)
                <div class="b-sticker">
                    <span class="b-small b-muted">Kijani's first concern</span>
                    <strong>{{ __('civic.category.'.$top) }}</strong>
                    <span class="b-small">{{ $raised->first() }} issues raised so far</span>
                </div>
            @endif
            <figcaption class="b-caption">Illustration. A campaign puts its own candidate photo here.</figcaption>
        </figure>
    </section>

    <section class="b-pledges" aria-label="The agenda in short">
        <ul class="b-wrap">
            <li lang="sw">Maji.<span>Piped water for Mlimani and Bondeni</span></li>
            <li lang="sw">Barabara.<span>Roads that hold in the rain</span></li>
            <li lang="sw">Ofisi inayojibu.<span>A ward office that answers</span></li>
        </ul>
    </section>

    <section class="b-section b-section-white">
        <div class="b-wrap b-split">
            <div>
                <div class="b-section-head">
                    <p class="b-sw" lang="sw">Manifesto ya Wananchi</p>
                    <h2 class="b-title">Kijani writes the agenda.</h2>
                    <p class="b-body">Residents raise issues on this site, by SMS or by USSD from any phone. Choose your polling centre to see what your neighbours are asking for. Only totals are shown, never what one person wrote.</p>
                </div>
                <div class="b-channels">
                    <div class="b-channel"><b>Online</b><span>Use the <a href="{{ route('site.raise', $campaign) }}">People's Manifesto form</a></span></div>
                    <div class="b-channel"><b>SMS</b><span>Text {{ $campaign->sms_keyword }} and your issue to {{ $campaign->sms_shortcode }}</span></div>
                    <div class="b-channel"><b>USSD</b><span>Dial {{ $campaign->ussd_code }} on any phone</span></div>
                </div>
            </div>

            <div x-data="areaBoard" data-board="{{ json_encode($board) }}">
                <div class="b-chips" role="group" aria-label="Choose your area">
                    @foreach ($board as $i => $area)
                        <button type="button" class="b-chip" data-area="{{ $i }}" aria-pressed="{{ $i === 0 ? 'true' : 'false' }}">{{ $area['area'] === 'Whole ward' ? 'Whole ward' : Str::before($area['area'], ' Primary') }}</button>
                    @endforeach
                </div>
                <div class="b-board" aria-live="polite">
                    <div class="b-board-top">
                        <strong data-area-name>{{ $board[0]['area'] }}</strong>
                        <span class="b-small b-muted"><span data-area-total>{{ $board[0]['total'] }}</span> issues</span>
                    </div>
                    <ol class="b-bars" data-bars>
                        @foreach ($board[0]['topics'] as $topic)
                            <li class="b-bar-row">
                                <span>{{ $topic['label'] }}</span>
                                <strong>{{ $topic['n'] }}</strong>
                                <progress max="{{ $board[0]['topics'][0]['n'] }}" value="{{ $topic['n'] }}">{{ $topic['n'] }}</progress>
                            </li>
                        @endforeach
                    </ol>
                </div>
                <div class="b-actions b-board-cta">
                    <a class="b-btn" href="{{ route('site.raise', $campaign) }}">Add your issue</a>
                </div>
            </div>
        </div>
    </section>

    <section class="b-section">
        <div class="b-wrap">
            <div class="b-section-head">
                <p class="b-sw" lang="sw">Ahadi zetu</p>
                <h2 class="b-title">Five commitments, in the order residents ranked them.</h2>
            </div>
            <ol class="b-agenda">
                @foreach ($campaign->agenda as $item)
                    <li>
                        <h3>{{ $item['title'] }}</h3>
                        <p class="b-muted">{{ $item['summary'] }}</p>
                        <span class="b-count">{{ $raised[$item['category']] ?? 0 }} issues</span>
                    </li>
                @endforeach
            </ol>
        </div>
    </section>

    <section class="b-section b-section-white">
        <div class="b-wrap b-split b-split-even">
            <blockquote class="b-quote">"Tell me what needs fixing. Then hold me to it."</blockquote>
            <div class="b-hero-text">
                <h2 class="b-title-sm">Meet {{ $first }}</h2>
                <p class="b-body">{{ $campaign->about }}</p>
                <div class="b-actions"><a class="b-btn b-btn-soft" href="{{ route('site.about', $campaign) }}">Read {{ $first }}'s story</a></div>
            </div>
        </div>
    </section>

    <section class="b-band b-section" id="join">
        <div class="b-wrap b-split b-split-even">
            <div class="b-hero-text">
                <h2 class="b-display b-page-title" lang="sw">Tembea na {{ $first }}.</h2>
                <p class="b-lead">Walk with {{ $first }}.</p>
                <p class="b-body">Join the campaign list for your polling centre. Volunteers knock on doors, run issue groups and stand as polling agents on {{ $campaign->election_on->format('j F') }}.</p>
            </div>
            @include('campaign-site._join-form', ['campaign' => $campaign, 'light' => false])
        </div>
    </section>
</x-layout.campaign-site>
