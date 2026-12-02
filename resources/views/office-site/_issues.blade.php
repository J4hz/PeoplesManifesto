<ol class="b-issues">
    @forelse ($issues as $i => $cluster)
        <li>
            <span class="b-rank">{{ ($start ?? 1) + $i }}</span>
            <span>
                <a href="{{ route('clusters.show', $cluster) }}">{{ $cluster->title }}</a>
                <span class="b-small b-muted">{{ __('civic.category.'.$cluster->category) }}, {{ trans_choice('civic.residents_count', $cluster->resident_count, ['count' => $cluster->resident_count]) }}</span>
            </span>
            <span class="b-status b-status-{{ $cluster->status }}">{{ __('civic.status.'.$cluster->status) }}</span>
        </li>
    @empty
        <li><span></span><span class="b-muted">Nothing open right now.</span><span></span></li>
    @endforelse
</ol>
