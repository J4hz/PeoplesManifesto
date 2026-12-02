@php $first = Str::before($campaign->candidate_name, ' '); @endphp
<x-layout.campaign-site :campaign="$campaign" title="Thank you" active="raise">
    <section class="b-wrap b-page-head">
        <h1 class="b-display b-page-title" lang="sw">Asante sana.</h1>
        <p class="b-lead">Your issue is in. {{ $first }}'s team reads every one, and the most raised become the agenda.</p>
        @if (session('follow_up'))
            <p class="b-notice">If {{ $first }} wins, her office will carry your issue over and contact you on the number you gave.</p>
        @endif
    </section>
    <section class="b-wrap b-grid-form">
        @if (session('group_url'))
            <div class="b-panel">
                <h2 class="b-title-sm">Your issue group</h2>
                <p class="b-body">A WhatsApp group of residents on the same issue, moderated by the campaign. Other members will see your number.</p>
                <div class="b-actions b-board-cta"><a class="b-btn b-btn-light" href="{{ session('group_url') }}" rel="noopener">Open the WhatsApp group</a></div>
            </div>
        @endif
        <div class="b-actions">
            <a class="b-btn" href="{{ route('site.raise', $campaign) }}">Raise another issue</a>
            <a class="b-btn b-btn-soft" href="{{ route('site.join', $campaign) }}">Join the campaign</a>
        </div>
    </section>
</x-layout.campaign-site>
