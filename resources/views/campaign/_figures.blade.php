{{-- Result figure inputs. Expects $candidates and optionally $values (figures array). --}}
<div class="figure-grid">
    @foreach ($candidates as $candidate)
        <label for="c{{ $candidate->id }}">{{ $candidate->name }}</label>
        <input id="c{{ $candidate->id }}" name="candidates[{{ $candidate->id }}]" type="number" inputmode="numeric" min="0" max="5000" required
               value="{{ old('candidates.'.$candidate->id, $values['candidates'][(string) $candidate->id] ?? '') }}">
    @endforeach
    <label for="rejected">Rejected ballots</label>
    <input id="rejected" name="rejected" type="number" inputmode="numeric" min="0" max="5000" required value="{{ old('rejected', $values['rejected'] ?? '') }}">
    <label for="total"><strong>Total votes cast</strong></label>
    <input id="total" name="total" type="number" inputmode="numeric" min="0" max="5000" required value="{{ old('total', $values['total'] ?? '') }}">
</div>
@foreach (['candidates', 'rejected', 'total'] as $field)
    <x-field-error :name="$field" />
@endforeach
@if ($errors->has('candidates.*'))
    <p class="field-error">{{ $errors->first('candidates.*') }}</p>
@endif
