@props(['title'])
{{-- Shell for a candidate's own public site: campaign site before the vote, office site after it. --}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0b3a28">
    <title>{{ $title }}</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    @vite(['resources/css/brand.css', 'resources/js/app.js'])
</head>
<body>
    <a class="skip-link" href="#main">{{ __('civic.skip_to_content') }}</a>
    @if (config('civic.demo.enabled'))
        <div class="demo-banner" role="note">Demo site with a sample candidate. Nothing here reaches a real campaign. <a href="{{ route('demo') }}">{{ __('civic.demo.guide') }}</a></div>
    @endif
    {{ $slot }}
    @stack('scripts')
</body>
</html>
