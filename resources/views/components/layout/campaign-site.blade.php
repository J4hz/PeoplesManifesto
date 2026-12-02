@props(['campaign', 'title' => null, 'active' => null])
@php
    $short = config('campaign.offices.'.$campaign->office_type.'.short');
    $first = Str::before($campaign->candidate_name, ' ');
@endphp
<x-layout.brand :title="($title ? $title.' | ' : '').$campaign->candidate_name.' for '.$short.', '.$campaign->area_name">
    <div class="b-strip">
        <div class="b-wrap">
            <span>No smartphone? Text <strong>{{ $campaign->sms_keyword }}</strong> and your issue to <strong>{{ $campaign->sms_shortcode }}</strong> or dial <strong>{{ $campaign->ussd_code }}</strong></span>
            <span>{{ $campaign->area_name }}, {{ $campaign->election_on->format('j F Y') }}</span>
        </div>
    </div>
    <header class="b-header">
        <div class="b-wrap">
            <a class="b-logo" href="{{ route('site.home', $campaign) }}">
                <x-brand-mark />
                <span class="b-logo-name">{{ $first }}<sup>{{ $campaign->election_on->format('Y') }}</sup></span>
                <span class="visually-hidden">{{ $campaign->candidate_name }} for {{ $short }}, home</span>
            </a>
            <nav class="b-nav" aria-label="Campaign site">
                <a href="{{ route('site.about', $campaign) }}" @if ($active === 'about') aria-current="page" @endif>Meet {{ $first }}</a>
                <a href="{{ route('site.agenda', $campaign) }}" @if ($active === 'agenda') aria-current="page" @endif>Agenda</a>
                <a href="{{ route('site.raise', $campaign) }}" @if ($active === 'raise') aria-current="page" @endif>People's Manifesto</a>
                <a href="{{ route('site.donate', $campaign) }}" @if ($active === 'donate') aria-current="page" @endif>Donate</a>
                <a class="b-btn" href="{{ route('site.join', $campaign) }}">Join the campaign</a>
            </nav>
        </div>
    </header>

    <main id="main">
        @if (session('status'))
            <div class="b-wrap"><p class="b-notice" role="status">{{ session('status') }}</p></div>
        @endif
        {{ $slot }}
    </main>

    <footer class="b-footer">
        <div class="b-wrap">
            <div class="b-footer-grid">
                <div>
                    <a class="b-logo" href="{{ route('site.home', $campaign) }}"><x-brand-mark /><span class="b-logo-name">{{ $first }}</span></a>
                    <p class="b-small">{{ $campaign->candidate_name }} for {{ $campaign->officeLabel() }}, {{ $campaign->area_name }}. Raise an issue from any phone: text {{ $campaign->sms_keyword }} to {{ $campaign->sms_shortcode }} or dial {{ $campaign->ussd_code }}.</p>
                </div>
                <div>
                    <h2>Campaign</h2>
                    <ul>
                        <li><a href="{{ route('site.about', $campaign) }}">Meet {{ $first }}</a></li>
                        <li><a href="{{ route('site.agenda', $campaign) }}">Agenda</a></li>
                        <li><a href="{{ route('site.raise', $campaign) }}">People's Manifesto</a></li>
                    </ul>
                </div>
                <div>
                    <h2>Take part</h2>
                    <ul>
                        <li><a href="{{ route('site.join', $campaign) }}">Join or volunteer</a></li>
                        <li><a href="{{ route('site.donate', $campaign) }}">Donate with M-Pesa</a></li>
                        <li><a href="{{ route('site.privacy', $campaign) }}">How we use your information</a></li>
                    </ul>
                </div>
            </div>
            <div class="b-footer-base">
                <span>Paid for by the {{ $campaign->candidate_name }} campaign.</span>
                <span>Text STOP to {{ $campaign->sms_shortcode }} to stop campaign messages.</span>
            </div>
        </div>
    </footer>
</x-layout.brand>
