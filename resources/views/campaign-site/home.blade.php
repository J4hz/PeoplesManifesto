<x-layout.campaign-site :campaign="$campaign">
    <section class="wrap wrap-page section split split-wide-left">
        <div class="flow">
            <span class="kicker">{{ $campaign->officeLabel() }}, {{ $campaign->area_name }}, {{ $campaign->election_on->format('j F Y') }}</span>
            <h1 class="display">{{ $campaign->tagline }}</h1>
            <p class="lede">This agenda was written from what residents told us. Tell Amina what needs fixing where you live, and see what your neighbours have raised.</p>
            <div class="row">
                <a class="btn" href="{{ route('site.raise', $campaign) }}">Raise an issue</a>
                <a class="btn btn-quiet" href="{{ route('site.agenda', $campaign) }}">Read the agenda</a>
            </div>
            <p class="small muted">No smartphone? Text your issue to <strong>{{ $campaign->sms_shortcode }}</strong> or dial <strong>{{ $campaign->ussd_code }}</strong>.</p>
        </div>

        <div class="card card-flush">
            <div class="card-head">
                <h2>What residents are raising</h2>
                <span class="small muted">{{ $total }} {{ Str::plural('issue', $total) }} so far</span>
            </div>
            <div class="card-body stack">
                @forelse ($raised as $category => $n)
                    <div>
                        <div class="row row-between"><span>{{ __('civic.category.'.$category) }}</span><span class="num">{{ $n }}</span></div>
                        <progress class="bar {{ $loop->first ? 'bar-ours' : '' }}" max="{{ $raised->first() }}" value="{{ $n }}">{{ $n }}</progress>
                    </div>
                @empty
                    <p class="muted">Nothing raised yet. Be the first.</p>
                @endforelse
            </div>
            <p class="small muted card-note">Totals only. We never publish what one person wrote.</p>
        </div>
    </section>

    <section class="page-band">
        <div class="wrap wrap-page section">
            <h2 class="h-section">The agenda</h2>
            <p class="section-lead">Five things Amina will work on first, in the order residents raised them.</p>
            <div class="grid-auto">
                @foreach ($campaign->agenda as $item)
                    <div class="card card-col">
                        <span class="kicker">{{ __('civic.category.'.$item['category']) }}</span>
                        <h3 class="h-card">{{ $item['title'] }}</h3>
                        <p class="muted">{{ $item['summary'] }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    <section class="wrap wrap-page section split">
        <div>
            <h2 class="h-section">Three ways to raise an issue</h2>
            <ul class="checklist">
                <li>On this site, through the <a href="{{ route('site.raise', $campaign) }}">People's Manifesto form</a></li>
                <li>By SMS: text your issue to {{ $campaign->sms_shortcode }}</li>
                <li>By USSD: dial {{ $campaign->ussd_code }} on any phone</li>
            </ul>
        </div>
        <div class="card">
            <h2>Your number, your choice</h2>
            <p class="muted">You can raise an issue without giving a number. If you do give one, we ask separately whether Amina's office may contact you after the election, whether you want to join a WhatsApp group on the issue, and whether you want campaign news. Text STOP to {{ $campaign->sms_shortcode }} at any time.</p>
        </div>
    </section>
</x-layout.campaign-site>
