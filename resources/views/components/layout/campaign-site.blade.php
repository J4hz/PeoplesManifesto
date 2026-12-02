@props(['campaign', 'title' => null, 'active' => null])
<x-layout.base :title="$title ? $title.' | '.$campaign->candidate_name : $campaign->candidate_name.' for '.config('campaign.offices.'.$campaign->office_type.'.short')">
    <header class="site-header">
        <div class="wrap wrap-page header-bar">
            <a class="brand" href="{{ route('site.home', $campaign) }}">
                <span class="monogram monogram-green">{{ collect(explode(' ', $campaign->candidate_name))->map(fn ($w) => mb_substr($w, 0, 1))->implode('') }}</span>
                <span class="brand-text"><span class="brand-name">{{ $campaign->candidate_name }}</span><span class="small muted">For {{ config('campaign.offices.'.$campaign->office_type.'.short') }}, {{ $campaign->area_name }}</span></span>
            </a>
            <nav class="header-nav" aria-label="Campaign site">
                <a href="{{ route('site.about', $campaign) }}" @if ($active === 'about') aria-current="page" @endif>About Amina</a>
                <a href="{{ route('site.agenda', $campaign) }}" @if ($active === 'agenda') aria-current="page" @endif>Agenda</a>
                <a href="{{ route('site.raise', $campaign) }}" @if ($active === 'raise') aria-current="page" @endif>People's Manifesto</a>
                <a href="{{ route('site.donate', $campaign) }}" @if ($active === 'donate') aria-current="page" @endif>Donate</a>
                <a class="btn" href="{{ route('site.join', $campaign) }}">Join the campaign</a>
            </nav>
        </div>
    </header>
    <main id="main">
        <x-flash />
        {{ $slot }}
    </main>
    <footer class="page-band">
        <div class="wrap wrap-page page-foot">
            <span>No smartphone? Text your issue to {{ $campaign->sms_shortcode }} or dial {{ $campaign->ussd_code }}. Standard network rates apply.</span>
            <span><a href="{{ route('site.privacy', $campaign) }}">How we use your information</a></span>
        </div>
    </footer>
</x-layout.base>
