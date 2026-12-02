<x-layout.office-site :campaign="$campaign" :leader="$leader" title="Ward issues" active="issues">
    <section class="wrap section stack">
        <h1>Ward issues</h1>
        <p class="muted">Ranked by how many residents raised each one, how serious it is and how far it has spread. Issues residents raised during the campaign and agreed to carry over are included.</p>
        <ul class="issue-list">
            @forelse ($open as $i => $cluster)
                <x-issue-card :cluster="$cluster" :rank="$open->firstItem() + $i" />
            @empty
                <li class="card"><p class="muted">No open issues.</p></li>
            @endforelse
        </ul>
        {{ $open->links('partials.pagination') }}
        @if ($done->isNotEmpty())
            <h2>Recently done</h2>
            <ul class="issue-list">
                @foreach ($done as $cluster)
                    <x-issue-card :cluster="$cluster" />
                @endforeach
            </ul>
        @endif
    </section>
</x-layout.office-site>
