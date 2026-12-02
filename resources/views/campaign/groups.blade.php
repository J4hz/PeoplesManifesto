<x-layout.staff title="Issue groups" active="c-groups">
    <div class="page-head">
        <h1>Issue groups</h1>
        <p>WhatsApp groups by topic and polling centre, run by campaign moderators. People are added only when they ask to join.</p>
    </div>
    <div class="card card-flush table-wrap">
        <table>
            <thead><tr><th scope="col">Topic</th><th scope="col">Centre</th><th scope="col" class="num">Members</th><th scope="col">Moderator</th><th scope="col">Invite link</th></tr></thead>
            <tbody>
                @foreach ($groups as $group)
                    <tr>
                        <th scope="row">{{ __('civic.category.'.$group->category) }}</th>
                        <td>{{ $group->centre }}</td>
                        <td class="num">{{ $group->members }}</td>
                        <td>{{ $group->moderator }}</td>
                        <td class="small"><a href="{{ $group->invite_url }}" rel="noopener">{{ Str::after($group->invite_url, 'https://') }}</a></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <section class="card stack">
        <h2>Asked to join, by topic</h2>
        <p class="muted small">Issues where the person ticked "add me to a group". If a topic has no group yet, open one and paste its link here.</p>
        <ul class="checklist">
            @foreach ($waiting as $category => $n)
                <li>{{ __('civic.category.'.$category) }}: {{ $n }}</li>
            @endforeach
        </ul>
    </section>
</x-layout.staff>
