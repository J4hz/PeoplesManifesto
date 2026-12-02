<x-layout.staff title="Issues raised" active="c-issues">
    <div class="page-head">
        <h1>Issues raised</h1>
        <p>From the website, SMS and USSD. Phone numbers are not shown here. The badges show what each person agreed to.</p>
    </div>

    <form method="GET" class="card card-tight row">
        <div class="field">
            <label for="category">Topic</label>
            <select id="category" name="category">
                <option value="">All topics</option>
                @foreach (config('civic.categories') as $category)
                    <option value="{{ $category }}" @selected(($filters['category'] ?? null) === $category)>{{ __('civic.category.'.$category) }}</option>
                @endforeach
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
            <thead><tr><th scope="col">Issue</th><th scope="col">Topic</th><th scope="col">Centre</th><th scope="col">Channel</th><th scope="col">Agreed to</th><th scope="col">Date</th></tr></thead>
            <tbody>
                @forelse ($issues as $issue)
                    <tr>
                        <td>{{ $issue->body }}</td>
                        <td>{{ __('civic.category.'.$issue->category) }}</td>
                        <td>{{ $issue->centre ?? '' }}</td>
                        <td>{{ strtoupper($issue->channel) }}</td>
                        <td>
                            @if ($issue->office_follow_up)<span class="pill pill-verified">Office follow-up</span>@endif
                            @if ($issue->join_group)<span class="pill">Group</span>@endif
                            @if ($issue->carried_at)<span class="pill pill-done">Carried over</span>@endif
                        </td>
                        <td class="nowrap">{{ $issue->created_at->format('j M') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="muted">No issues match.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $issues->links('partials.pagination') }}
</x-layout.staff>
