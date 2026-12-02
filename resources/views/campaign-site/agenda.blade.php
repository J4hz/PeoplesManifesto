<x-layout.campaign-site :campaign="$campaign" title="Agenda" active="agenda">
    <section class="wrap wrap-page section">
        <h1 class="display">The agenda</h1>
        <p class="lede">Each item comes from issues residents raised. The count beside each one is how many issues on that topic have come in so far.</p>
    </section>
    <section class="wrap wrap-page stack-lg section-tight">
        @foreach ($campaign->agenda as $i => $item)
            <article class="card split split-wide-left">
                <div>
                    <span class="kicker">{{ $i + 1 }}. {{ __('civic.category.'.$item['category']) }}</span>
                    <h2 class="h-card">{{ $item['title'] }}</h2>
                    <p class="muted">{{ $item['summary'] }}</p>
                </div>
                <div class="stat">
                    <div class="stat-value">{{ $raised[$item['category']] ?? 0 }}</div>
                    <div class="stat-label">issues raised on {{ Str::lower(__('civic.category.'.$item['category'])) }}</div>
                </div>
            </article>
        @endforeach
        <p><a class="btn" href="{{ route('site.raise', $campaign) }}">Something missing? Raise it</a></p>
    </section>
</x-layout.campaign-site>
