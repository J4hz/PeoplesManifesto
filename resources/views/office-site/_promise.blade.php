@php $labels = ['done' => 'Done', 'in_progress' => 'In progress', 'not_started' => 'Not started']; @endphp
<article class="card card-col">
    <div class="row row-between">
        <span class="kicker">{{ __('civic.category.'.$item['category']) }}</span>
        <span class="pill pill-{{ ['done' => 'done', 'in_progress' => 'in_progress', 'not_started' => 'open'][$item['status']] }}">{{ $labels[$item['status']] }}</span>
    </div>
    <h3 class="h-card">{{ $item['title'] }}</h3>
    <p class="muted">{{ $item['summary'] }}</p>
    <div class="card-foot"><strong>Progress:</strong> {{ $item['progress'] }}</div>
</article>
