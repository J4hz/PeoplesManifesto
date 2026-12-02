<x-layout.staff title="Verification room" active="c-verify">
    <div class="page-head">
        <h1>Verification room</h1>
        <p>{{ $waiting }} {{ Str::plural('form', $waiting) }} waiting. Type what you see on the photo. You will not see the agent's figures, so the two entries are independent.</p>
    </div>

    @if ($form === null)
        <div class="card"><p class="muted">No forms waiting. New photos appear here as agents send them.</p></div>
    @else
        <div class="grid-2">
            <section class="card stack">
                <h2>{{ $form->station->label() }}</h2>
                <p class="small muted">{{ $form->station->code }} &middot; {{ $form->station->registered_voters }} registered &middot; sent {{ $form->photo_taken_at->format('H:i') }}</p>
                @if ($form->photo_path)
                    <img class="form-photo" src="{{ route('campaign.verify.photo', $form) }}" alt="Photo of the result form for {{ $form->station->label() }}">
                @else
                    <p class="notice notice-warn">The agent sent figures without a photo. Call the agent and ask for one before you enter anything.</p>
                @endif
            </section>
            <section class="card stack">
                <h2>Your entry</h2>
                <form method="POST" action="{{ route('campaign.verify.store', $form) }}" class="stack" novalidate>
                    @csrf
                    @include('campaign._figures', ['candidates' => $candidates, 'values' => null])
                    <button class="btn btn-block" type="submit">Save and open the next form</button>
                </form>
            </section>
        </div>
    @endif
</x-layout.staff>
