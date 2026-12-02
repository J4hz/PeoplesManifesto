@props(['campaign', 'leader', 'title' => null, 'active' => null])
<x-layout.base :title="($title ? $title.' | ' : '').$leader->name">
    <header class="site-header">
        <div class="wrap wrap-page header-bar">
            <a class="brand" href="{{ route('office.home', $campaign) }}">
                <span class="monogram">AW</span>
                <span class="brand-text"><span class="brand-name">{{ $leader->name }}</span><span class="small muted">{{ $campaign->officeLabel() }}, {{ $campaign->area_name }}</span></span>
            </a>
            <nav class="header-nav" aria-label="Office site">
                <a href="{{ route('office.promises', $campaign) }}" @if ($active === 'promises') aria-current="page" @endif>Promises</a>
                <a href="{{ route('office.issues', $campaign) }}" @if ($active === 'issues') aria-current="page" @endif>Ward issues</a>
                <a href="{{ route('leaders.show', $leader) }}">Ratings record</a>
                <a class="btn" href="{{ auth('citizen')->check() ? route('home') : route('citizen.sign-in') }}">Raise an issue</a>
            </nav>
        </div>
    </header>
    <main id="main">
        {{ $slot }}
    </main>
    <footer class="page-band">
        <div class="wrap wrap-page page-foot">
            <span>Ward office open Monday to Friday, 8am to 5pm. No smartphone? Text your issue to {{ $campaign->sms_shortcode }} or dial {{ $campaign->ussd_code }}.</span>
            <span><a href="{{ route('privacy') }}">Privacy notice</a></span>
        </div>
    </footer>
</x-layout.base>
