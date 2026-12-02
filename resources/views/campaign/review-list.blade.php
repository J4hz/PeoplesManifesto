<x-layout.staff title="Supervisor review" active="c-review">
    <div class="page-head">
        <h1>Supervisor review</h1>
        <p>Forms where the two entries disagree or an automatic check failed. Read the photo and settle the figures.</p>
    </div>
    @forelse ($forms as $form)
        <a class="card row row-between card-link" href="{{ route('campaign.review.show', $form) }}">
            <span><strong>{{ $form->station->label() }}</strong><br><span class="small muted">{{ $form->flag_reason }}</span></span>
            <span class="small muted">Sent {{ $form->photo_taken_at->format('H:i') }} by {{ $form->agent->name }}</span>
        </a>
    @empty
        <div class="card"><p class="muted">Nothing waiting for review.</p></div>
    @endforelse
</x-layout.staff>
