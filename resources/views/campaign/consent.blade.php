<x-layout.staff title="Consent log" active="c-consent">
    <div class="page-head">
        <h1>Consent log</h1>
        <p>Every yes, no and withdrawal, with the channel and the version of the wording the person saw. Numbers are stored only as a keyed hash in this log.</p>
    </div>
    <div class="stats">
        @foreach (['office_follow_up' => 'Office follow-up', 'group' => 'WhatsApp group', 'sms_updates' => 'Campaign SMS'] as $scope => $label)
            <x-stat-tile :value="($summary[$scope]['granted'] ?? 0).' yes'" :label="$label.': '.($summary[$scope]['declined'] ?? 0).' no, '.($summary[$scope]['withdrawn'] ?? 0).' withdrawn'" />
        @endforeach
    </div>
    <div class="card card-flush table-wrap">
        <table>
            <thead><tr><th scope="col">When</th><th scope="col">Person</th><th scope="col">Consent</th><th scope="col">Answer</th><th scope="col">Channel</th><th scope="col">Wording</th></tr></thead>
            <tbody>
                @foreach ($log as $entry)
                    <tr>
                        <td class="nowrap">{{ $entry->created_at->format('j M Y, H:i') }}</td>
                        <td class="small muted">{{ substr($entry->phone_hash, 0, 10) }}</td>
                        <td>{{ ['office_follow_up' => 'Office follow-up', 'group' => 'WhatsApp group', 'sms_updates' => 'Campaign SMS'][$entry->scope] }}</td>
                        <td><span class="pill pill-{{ ['granted' => 'verified', 'declined' => 'pending', 'withdrawn' => 'flagged'][$entry->status] }}">{{ ucfirst($entry->status) }}</span></td>
                        <td>{{ strtoupper($entry->channel) }}</td>
                        <td>{{ $entry->wording_version }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    {{ $log->links('partials.pagination') }}
</x-layout.staff>
