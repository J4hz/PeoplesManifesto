<x-layout.staff title="Supporters" active="c-people">
    <div class="page-head">
        <h1>Supporters and volunteers</h1>
        <p>Numbers are masked. Campaign SMS goes only to people with "Yes" in the SMS column.</p>
    </div>
    <form method="GET" class="card card-tight row">
        <div class="field">
            <label for="role">Who</label>
            <select id="role" name="role">
                <option value="">Everyone</option>
                <option value="supporter" @selected(($filters['role'] ?? null) === 'supporter')>Supporters</option>
                <option value="volunteer" @selected(($filters['role'] ?? null) === 'volunteer')>Volunteers</option>
            </select>
        </div>
        <div class="field">
            <label for="centre">Polling centre</label>
            <select id="centre" name="centre">
                <option value="">All centres</option>
                @foreach ($campaign->centres() as $centre)
                    <option value="{{ $centre }}" @selected(($filters['centre'] ?? null) === $centre)>{{ $centre }}</option>
                @endforeach
            </select>
        </div>
        <button class="btn btn-quiet" type="submit">Filter</button>
    </form>
    <div class="card card-flush table-wrap">
        <table>
            <thead><tr><th scope="col">Name</th><th scope="col">Phone</th><th scope="col">Centre</th><th scope="col">Role</th><th scope="col">Joined by</th><th scope="col">Campaign SMS</th></tr></thead>
            <tbody>
                @foreach ($people as $person)
                    <tr>
                        <th scope="row">{{ $person->name ?? 'No name given' }}</th>
                        <td class="nowrap">{{ $person->maskedPhone() }}</td>
                        <td>{{ $person->centre }}</td>
                        <td>{{ ucfirst($person->role) }}</td>
                        <td>{{ strtoupper($person->channel) }}</td>
                        <td>{{ $person->sms_updates ? 'Yes' : 'No' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    {{ $people->links('partials.pagination') }}
</x-layout.staff>
