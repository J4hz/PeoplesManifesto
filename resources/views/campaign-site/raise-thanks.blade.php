<x-layout.campaign-site :campaign="$campaign" title="Thank you" active="raise">
    <section class="wrap section stack">
        <h1>Thank you, your issue is in</h1>
        <p class="lede">Amina's team reads every issue. The most raised become the agenda.</p>
        @if (session('follow_up'))
            <div class="notice">If Amina wins, her office will carry your issue over and contact you on the number you gave.</div>
        @endif
        @if (session('group_url'))
            <div class="card">
                <h2>Your issue group</h2>
                <p class="muted">The group is moderated by the campaign. Other members will see your number.</p>
                <a class="btn" href="{{ session('group_url') }}" rel="noopener">Open the WhatsApp group</a>
            </div>
        @endif
        <div class="row">
            <a class="btn btn-quiet" href="{{ route('site.raise', $campaign) }}">Raise another issue</a>
            <a class="btn btn-quiet" href="{{ route('site.join', $campaign) }}">Join the campaign</a>
        </div>
    </section>
</x-layout.campaign-site>
