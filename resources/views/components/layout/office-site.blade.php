@props(['campaign', 'leader', 'title' => null, 'active' => null])
@php $raiseUrl = auth('citizen')->check() ? route('home') : route('citizen.sign-in'); @endphp
<x-layout.brand :title="($title ? $title.' | ' : '').$leader->name.', '.$campaign->officeLabel()">
    <div class="b-strip">
        <div class="b-wrap">
            <span>Raise an issue from any phone: text <strong>{{ $campaign->sms_keyword }}</strong> to <strong>{{ $campaign->sms_shortcode }}</strong> or dial <strong>{{ $campaign->ussd_code }}</strong></span>
            <span>Ward office, {{ $campaign->area_name }}</span>
        </div>
    </div>
    <header class="b-header">
        <div class="b-wrap">
            <a class="b-logo" href="{{ route('office.home', $campaign) }}">
                <x-brand-mark />
                <span class="b-logo-name">{{ Str::after($leader->name, 'Hon. ') }}</span>
            </a>
            <nav class="b-nav" aria-label="Office site">
                <a href="{{ route('office.promises', $campaign) }}" @if ($active === 'promises') aria-current="page" @endif>Promises</a>
                <a href="{{ route('office.issues', $campaign) }}" @if ($active === 'issues') aria-current="page" @endif>Ward issues</a>
                <a href="{{ route('leaders.show', $leader) }}">Ratings record</a>
                <a class="b-btn" href="{{ $raiseUrl }}">Raise an issue</a>
            </nav>
        </div>
    </header>
    <main id="main">
        {{ $slot }}
    </main>
    <footer class="b-footer">
        <div class="b-wrap">
            <div class="b-footer-grid">
                <div>
                    <a class="b-logo" href="{{ route('office.home', $campaign) }}"><x-brand-mark /><span class="b-logo-name">{{ Str::after($leader->name, 'Hon. ') }}</span></a>
                    <p class="b-small">{{ $leader->name }}, {{ $campaign->officeLabel() }} for {{ $campaign->area_name }}.</p>
                </div>
                <div>
                    <h2>The office</h2>
                    <ul>
                        <li><a href="{{ route('office.promises', $campaign) }}">Promises</a></li>
                        <li><a href="{{ route('office.issues', $campaign) }}">Ward issues</a></li>
                        <li><a href="{{ route('leaders.show', $leader) }}">Ratings record</a></li>
                    </ul>
                </div>
                <div>
                    <h2>Residents</h2>
                    <ul>
                        <li><a href="{{ $raiseUrl }}">Raise an issue</a></li>
                        <li><a href="{{ route('privacy') }}">Privacy notice</a></li>
                    </ul>
                </div>
            </div>
            <div class="b-footer-base">
                <span>Ward office open Monday to Friday, 8am to 5pm.</span>
                <span>Text STOP to {{ $campaign->sms_shortcode }} to stop messages.</span>
            </div>
        </div>
    </footer>
</x-layout.brand>
