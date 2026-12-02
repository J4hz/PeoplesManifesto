<ul class="list-plain stack small">
    @foreach ($checks as $name => $check)
        <li class="{{ $check['ok'] === false ? 'check-bad' : ($check['ok'] ? 'check-ok' : 'muted') }}">
            <x-icon :name="$check['ok'] === false ? 'alert' : ($check['ok'] ? 'check' : 'minus')" />
            <strong>{{ ['arithmetic' => 'Adds up', 'turnout' => 'Turnout', 'location' => 'Location'][$name] ?? $name }}:</strong>
            {{ $check['detail'] }}
        </li>
    @endforeach
</ul>
