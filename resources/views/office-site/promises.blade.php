<x-layout.office-site :campaign="$campaign" :leader="$leader" title="Promises" active="promises">
    <section class="wrap wrap-page section">
        <h1 class="display">Promises</h1>
        <p class="lede">Each promise came from issues residents raised during the campaign. The office updates the progress line as work moves.</p>
    </section>
    <section class="wrap wrap-page section-tight grid-auto grid-auto-wide">
        @foreach ($campaign->agenda as $item)
            @include('office-site._promise', ['item' => $item])
        @endforeach
    </section>
</x-layout.office-site>
