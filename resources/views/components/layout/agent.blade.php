@props(['title' => null])
@php $agent = auth('agent')->user(); @endphp
<x-layout.base :title="$title ? $title.' | Agent' : 'Agent'">
    <header class="site-header">
        <div class="wrap agent-main header-bar">
            <a class="brand" href="{{ $agent ? route('agent.home') : route('agent.sign-in') }}">
                <span class="monogram monogram-green">AG</span>
                <span class="brand-text"><span class="brand-name">Agent</span><span class="small muted">{{ $agent ? $agent->campaign->candidate_name.' campaign' : 'Polling and tally-centre agents' }}</span></span>
            </a>
            @if ($agent)
                <form method="POST" action="{{ route('agent.sign-out') }}" class="inline-form">
                    @csrf
                    <button class="btn btn-quiet btn-small" type="submit">Sign out</button>
                </form>
            @endif
        </div>
    </header>
    <main id="main" class="site-main">
        <div class="wrap agent-main stack">
            <x-flash />
            {{ $slot }}
        </div>
    </main>
</x-layout.base>
