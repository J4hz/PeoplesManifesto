@php
    $stamps = [
        'done' => ['Imetimizwa', 'Kept'],
        'in_progress' => ['Inaendelea', 'Under way'],
        'not_started' => ['Bado', 'Not yet'],
    ];
    [$sw, $en] = $stamps[$item['status']];
@endphp
<li class="b-promise">
    <div>
        <p class="b-small b-muted">{{ __('civic.category.'.$item['category']) }}</p>
        <h3>{{ $item['title'] }}</h3>
    </div>
    <p class="b-muted"><strong>Progress:</strong> {{ $item['progress'] }}</p>
    <span class="b-stamp b-stamp-{{ $item['status'] }}"><span lang="sw">{{ $sw }}</span><small>{{ $en }}</small></span>
</li>
