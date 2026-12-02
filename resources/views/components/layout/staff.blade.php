@props(['title' => null, 'active' => null])
@php $user = auth('web')->user(); @endphp
<x-layout.base :title="$title">
    <header class="site-header">
        <div class="wrap wrap-wide">
            <a class="wordmark" href="{{ \App\Http\Responses\StaffHomeRedirect::homeFor($user) }}">
                <img src="{{ asset('favicon.svg') }}" alt="" width="28" height="28">
                {{ config('app.name') }}
            </a>
            @if ($user)
                <div class="row">
                    <span class="muted small">
                        {{ $user->name }}
                        @if ($user->leader) &middot; {{ $user->leader->office->name }} @endif
                        @if ($user->campaign) &middot; {{ $user->campaign->candidate_name }} campaign @endif
                    </span>
                    <form method="POST" action="{{ route('logout') }}" class="inline-form">
                        @csrf
                        <button type="submit" class="btn btn-quiet btn-small"><x-icon name="log-out" /> {{ __('leader.nav.sign_out') }}</button>
                    </form>
                </div>
            @endif
        </div>
    </header>

    <main id="main" class="site-main">
        <div class="wrap wrap-wide">
            @if ($user && $user->hasConfirmedTwoFactor())
                <div class="shell">
                    <nav class="side-nav" aria-label="{{ __('leader.nav.label') }}">
                        @can('leader-dashboard')
                            <a href="{{ route('dashboard') }}" @if ($active === 'overview') aria-current="page" @endif><x-icon name="home" /> {{ __('leader.nav.overview') }}</a>
                            <a href="{{ route('dashboard.reports') }}" @if ($active === 'reports') aria-current="page" @endif><x-icon name="message" /> {{ __('leader.nav.reports') }}</a>
                            <a href="{{ route('dashboard.ratings') }}" @if ($active === 'ratings') aria-current="page" @endif><x-icon name="star" /> {{ __('leader.nav.ratings') }}</a>
                            <a href="{{ route('dashboard.audit') }}" @if ($active === 'audit') aria-current="page" @endif><x-icon name="file" /> {{ __('leader.nav.audit') }}</a>
                        @endcan
                        @can('admin')
                            <a href="{{ route('admin') }}" @if ($active === 'admin') aria-current="page" @endif><x-icon name="home" /> {{ __('admin.nav.overview') }}</a>
                            <a href="{{ route('admin.reports') }}" @if ($active === 'admin-reports') aria-current="page" @endif><x-icon name="message" /> {{ __('leader.nav.reports') }}</a>
                            <a href="{{ route('admin.wards') }}" @if ($active === 'wards') aria-current="page" @endif><x-icon name="map-pin" /> {{ __('admin.nav.wards') }}</a>
                            <a href="{{ route('admin.people') }}" @if ($active === 'people') aria-current="page" @endif><x-icon name="users" /> {{ __('admin.nav.people') }}</a>
                            <a href="{{ route('admin.intake') }}" @if ($active === 'intake') aria-current="page" @endif><x-icon name="message" /> {{ __('admin.nav.intake') }}</a>
                            <a href="{{ route('admin.ai-usage') }}" @if ($active === 'ai') aria-current="page" @endif><x-icon name="clock" /> {{ __('admin.nav.ai') }}</a>
                            <a href="{{ route('admin.audit') }}" @if ($active === 'audit-all') aria-current="page" @endif><x-icon name="file" /> {{ __('admin.nav.audit') }}</a>
                        @endcan
                        @can('campaign')
                            <span class="side-nav-label">Campaign</span>
                            <a href="{{ route('campaign.overview') }}" @if ($active === 'c-overview') aria-current="page" @endif><x-icon name="home" /> Overview</a>
                            <a href="{{ route('campaign.issues') }}" @if ($active === 'c-issues') aria-current="page" @endif><x-icon name="message" /> Issues raised</a>
                            <a href="{{ route('campaign.people') }}" @if ($active === 'c-people') aria-current="page" @endif><x-icon name="users" /> Supporters</a>
                            <a href="{{ route('campaign.groups') }}" @if ($active === 'c-groups') aria-current="page" @endif><x-icon name="users" /> Issue groups</a>
                            <a href="{{ route('campaign.messages') }}" @if ($active === 'c-messages') aria-current="page" @endif><x-icon name="message" /> SMS to supporters</a>
                            <a href="{{ route('campaign.consent') }}" @if ($active === 'c-consent') aria-current="page" @endif><x-icon name="shield" /> Consent log</a>
                            <span class="side-nav-label">Election day</span>
                            <a href="{{ route('campaign.agents') }}" @if ($active === 'c-agents') aria-current="page" @endif><x-icon name="map-pin" /> Stations and agents</a>
                        @endcan
                        @can('verify-forms')
                            <a href="{{ route('campaign.verify') }}" @if ($active === 'c-verify') aria-current="page" @endif><x-icon name="check" /> Verification room</a>
                        @endcan
                        @can('campaign')
                            <a href="{{ route('campaign.review') }}" @if ($active === 'c-review') aria-current="page" @endif><x-icon name="alert" /> Supervisor review</a>
                            <a href="{{ route('campaign.tally') }}" @if ($active === 'c-tally') aria-current="page" @endif><x-icon name="trending-up" /> Live tally</a>
                            <a href="{{ route('campaign.payouts') }}" @if ($active === 'c-payouts') aria-current="page" @endif><x-icon name="clock" /> Agent payments</a>
                            <span class="side-nav-label">After the win</span>
                            <a href="{{ route('campaign.handover') }}" @if ($active === 'c-handover') aria-current="page" @endif><x-icon name="file" /> Hand over to office</a>
                        @endcan
                        <a href="{{ route('staff.security') }}" @if ($active === 'security') aria-current="page" @endif><x-icon name="shield" /> {{ __('leader.nav.security') }}</a>
                    </nav>
                    <div class="stack">
                        <x-flash />
                        {{ $slot }}
                    </div>
                </div>
            @else
                <div class="stack narrow">
                    <x-flash />
                    {{ $slot }}
                </div>
            @endif
        </div>
    </main>
</x-layout.base>
