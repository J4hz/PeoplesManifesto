@props(['title' => null])
<x-layout.base :title="$title">
    <header class="site-header">
        <div class="wrap wrap-page header-bar">
            <a class="brand" href="{{ route('demo') }}">
                <span class="monogram">PM</span>
                <span class="brand-text"><span class="brand-name">The People's Manifesto</span><span class="small muted">Campaign platform demo</span></span>
            </a>
            <nav class="header-nav" aria-label="Sections">
                <a href="{{ route('demo') }}#how">How it works</a>
                <a href="{{ route('demo') }}#people">Who uses what</a>
                <a href="{{ route('demo') }}#election">Election day</a>
                <a href="{{ route('demo') }}#data">Data protection</a>
                <a class="btn" href="{{ route('demo') }}#try">Try the demo</a>
            </nav>
        </div>
    </header>
    <main id="main">
        {{ $slot }}
    </main>
    <footer class="wrap wrap-page page-foot">
        <span>Amina Wekesa, Kijani Ward and every figure in this demo are samples. This is not a real campaign.</span>
        <span>SMS 40XXX and USSD *XXX# are placeholders until codes are issued.</span>
    </footer>
</x-layout.base>
