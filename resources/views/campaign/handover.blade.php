<x-layout.staff title="Hand over to the office" active="c-handover">
    <div class="page-head">
        <h1>Hand over to the office</h1>
        <p>After the swearing in, issues whose raisers ticked "office follow-up" become reports in the office's ward, under the resident's own account. Nothing else moves.</p>
    </div>
    <div class="stats">
        <x-stat-tile :value="$waiting" label="Ready to carry over" />
        <x-stat-tile :value="$carried" label="Already carried over" />
        <x-stat-tile :value="$stays" label="No follow-up agreed, totals only" />
        <x-stat-tile :value="$leader?->name ?? 'Not set up'" label="Office account" />
    </div>
    <div class="grid-2">
        <div class="card">
            <h2>Moves to the office</h2>
            <ul class="checklist">
                <li>Issues with office follow-up agreed, and the number given with them</li>
                <li>Totals by topic and area for everything else</li>
                <li>The agenda, shown as promises with progress on the office site</li>
            </ul>
        </div>
        <div class="card">
            <h2>Stays here and is deleted after the petition period</h2>
            <ul class="checklist">
                <li>Supporter and volunteer lists, and campaign SMS lists</li>
                <li>WhatsApp group lists</li>
                <li>Agents, forms, payments and tally records</li>
            </ul>
        </div>
    </div>
    <form method="POST" action="{{ route('campaign.handover.store') }}" class="card stack" novalidate>
        @csrf
        <label class="checkbox">
            <input type="checkbox" name="confirm" value="1">
            <span>{{ $campaign->candidate_name }} has been sworn in as {{ $campaign->officeLabel() }} for {{ $campaign->area_name }}.</span>
        </label>
        <x-field-error name="confirm" />
        <div class="row">
            <button class="btn" type="submit" @disabled($waiting === 0)>Carry over {{ $waiting }} {{ Str::plural('issue', $waiting) }}</button>
            @if ($leader)<a class="btn btn-quiet" href="{{ route('office.home', $campaign) }}">Open the office site</a>@endif
        </div>
        @if ($campaign->handed_over_at)
            <p class="small muted">Last handover {{ $campaign->handed_over_at->format('j M Y, H:i') }}.</p>
        @endif
    </form>
</x-layout.staff>
