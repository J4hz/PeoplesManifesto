<x-layout.campaign-site :campaign="$campaign" title="Agenda" active="agenda">
    <section class="b-wrap b-page-head">
        <p class="b-sw" lang="sw">Ahadi zetu</p>
        <h1 class="b-display b-page-title">The agenda Kijani wrote.</h1>
        <p class="b-lead">Each commitment comes from issues residents raised. The count is how many issues on that topic have come in so far.</p>
    </section>
    <section class="b-wrap b-section-tight">
        <ol class="b-agenda">
            @foreach ($campaign->agenda as $item)
                <li>
                    <h3>{{ $item['title'] }}</h3>
                    <p class="b-muted">{{ $item['summary'] }}</p>
                    <span class="b-count">{{ $raised[$item['category']] ?? 0 }} issues</span>
                </li>
            @endforeach
        </ol>
        <div class="b-actions b-board-cta"><a class="b-btn" href="{{ route('site.raise', $campaign) }}">Something missing? Raise it</a></div>
    </section>
</x-layout.campaign-site>
