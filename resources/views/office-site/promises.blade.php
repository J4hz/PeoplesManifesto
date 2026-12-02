<x-layout.office-site :campaign="$campaign" :leader="$leader" title="Promises" active="promises">
    <section class="b-wrap b-page-head">
        <p class="b-sw" lang="sw">Daftari la ahadi</p>
        <h1 class="b-display b-page-title" lang="sw">Ahadi ni deni.</h1>
        <p class="b-lead">Each promise came from issues residents raised during the campaign. The office updates the progress line as work moves.</p>
    </section>
    <section class="b-wrap b-section-tight">
        <ul class="b-ledger">
            @foreach ($campaign->agenda as $item)
                @include('office-site._promise', ['item' => $item])
            @endforeach
        </ul>
    </section>
</x-layout.office-site>
