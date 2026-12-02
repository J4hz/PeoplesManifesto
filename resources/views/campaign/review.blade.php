<x-layout.staff :title="'Review, '.$form->station->label()" active="c-review">
    <div class="page-head">
        <h1>{{ $form->station->label() }}</h1>
        <p>{{ $form->flag_reason }}</p>
    </div>
    <div class="grid-2">
        <section class="card stack">
            <h2>Photo</h2>
            @if ($form->photo_path)
                <img class="form-photo" src="{{ route('campaign.verify.photo', $form) }}" alt="Photo of the result form for {{ $form->station->label() }}">
            @else
                <p class="muted">No photo. The agent sent figures only.</p>
            @endif
            @include('campaign._checks', ['checks' => $form->checks])
        </section>
        <section class="card stack">
            <h2>The two entries</h2>
            <div class="table-wrap">
                <table class="compare-table">
                    <thead><tr><th scope="col"></th><th scope="col" class="num">Agent, {{ $form->agent->name }}</th><th scope="col" class="num">Verifier, {{ $form->verifier?->name }}</th></tr></thead>
                    <tbody>
                        @foreach ($candidates as $c)
                            <tr>
                                <th scope="row">{{ $c->name }}</th>
                                <td class="num {{ in_array('candidate:'.$c->id, $diff) ? 'diff' : '' }}">{{ $form->agent_figures['candidates'][(string) $c->id] ?? '' }}</td>
                                <td class="num {{ in_array('candidate:'.$c->id, $diff) ? 'diff' : '' }}">{{ $form->verifier_figures['candidates'][(string) $c->id] ?? '' }}</td>
                            </tr>
                        @endforeach
                        @foreach (['rejected' => 'Rejected', 'total' => 'Total cast'] as $key => $label)
                            <tr>
                                <th scope="row">{{ $label }}</th>
                                <td class="num {{ in_array($key, $diff) ? 'diff' : '' }}">{{ $form->agent_figures[$key] }}</td>
                                <td class="num {{ in_array($key, $diff) ? 'diff' : '' }}">{{ $form->verifier_figures[$key] ?? '' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <form method="POST" action="{{ route('campaign.review.store', $form) }}" class="stack" novalidate>
                @csrf
                <h3>Figures as they appear on the photo</h3>
                @include('campaign._figures', ['candidates' => $candidates, 'values' => null])
                <div class="field">
                    <label for="note">Note for the evidence pack</label>
                    <input id="note" name="note" type="text" maxlength="300" value="{{ old('note') }}" placeholder="For example: verifier swapped two digits, photo clearly shows 241">
                    <x-field-error name="note" />
                </div>
                <button class="btn" type="submit">Save as verified</button>
            </form>
        </section>
    </div>
</x-layout.staff>
