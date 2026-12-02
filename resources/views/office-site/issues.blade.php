<x-layout.office-site :campaign="$campaign" :leader="$leader" title="Ward issues" active="issues">
    <section class="b-wrap b-page-head">
        <p class="b-sw" lang="sw">Mnachosema</p>
        <h1 class="b-display b-page-title">Ward issues, ranked.</h1>
        <p class="b-lead">By how many residents raised each one, how serious it is and how far it has spread. Issues raised during the campaign are here too, where residents agreed.</p>
    </section>
    <section class="b-wrap b-section-tight">
        @include('office-site._issues', ['issues' => $open, 'start' => $open->firstItem() ?? 1])
        {{ $open->links('partials.pagination') }}
        @if ($done->isNotEmpty())
            <h2 class="b-title-sm b-done-head">Recently fixed</h2>
            @include('office-site._issues', ['issues' => $done])
        @endif
    </section>
</x-layout.office-site>
