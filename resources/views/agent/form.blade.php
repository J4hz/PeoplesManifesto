<x-layout.agent title="Results form">
    <section class="stack">
        <h1>{{ $campaign->formName() }}</h1>
        <p class="muted">{{ $station->label() }}. Take the photo now, at the station. Then type the figures exactly as written on the form.</p>
    </section>
    <form method="POST" action="{{ route('agent.form.store') }}" enctype="multipart/form-data" class="card stack" novalidate x-data="agentForm" data-home="{{ route('agent.home') }}">
        @csrf
        <div class="field">
            <label for="photo">Photo of the signed form</label>
            <input id="photo" name="photo" type="file" accept="image/*" capture="environment" required>
            <p class="hint">Hold the phone flat over the form, with all four corners and the stamp in the picture.</p>
            <x-field-error name="photo" />
        </div>
        <h2>Figures on the form</h2>
        @include('campaign._figures', ['candidates' => $candidates, 'values' => null])
        @include('agent._location')
        <button class="btn btn-block" type="submit">Send the form</button>
        <p class="notice notice-warn queue-note" data-queue-note hidden></p>
    </form>
</x-layout.agent>
