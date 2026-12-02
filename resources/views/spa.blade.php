<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" media="(prefers-color-scheme: light)" content="#fcfcfc">
    <meta name="theme-color" media="(prefers-color-scheme: dark)" content="#232427">
    @php
        // Public site pages: server-side title, description, canonical and og: tags for crawlers and link previews.
        $siteHead = \App\Http\Controllers\Spa\Site\PublicSiteController::headTags(request()->path());
    @endphp
    @if ($siteHead !== '')
    {!! $siteHead !!}
    @else
    <title>TattooMe</title>
    @endif
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('spa/brand/icon-32.png') }}">
    <link rel="icon" type="image/png" sizes="192x192" href="{{ asset('spa/brand/icon-192.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('spa/brand/apple-icon.png') }}">
    <script>
        // Theme before first paint (no light flash in dark mode). Same storage key the theme switch uses.
        (function () {
            try {
                var t = localStorage.getItem('tm:theme') || 'system';
                var dark = t === 'dark' || (t === 'system' && matchMedia('(prefers-color-scheme: dark)').matches);
                document.documentElement.classList.toggle('dark', dark);
            } catch (e) {}
        })();
        // Missing uploads show a neutral placeholder instead of a broken image.
        document.addEventListener('error', function (e) {
            var t = e.target;
            if (t && t.tagName === 'IMG' && !t.dataset.fallback) {
                t.dataset.fallback = '1';
                t.removeAttribute('srcset');
                t.src = @json(asset('spa/brand/placeholder-image.svg'));
            }
        }, true);
        window.__TM__ = {
            base: @json(rtrim(parse_url(url('/'), PHP_URL_PATH) ?? '', '/')),
            apiBase: @json(rtrim(parse_url(url('/spa-api'), PHP_URL_PATH) ?: '/spa-api', '/')),
            asset: @json(rtrim(asset('/'), '/')),
            legacy: {
                customerRegister: @json(route('customers.create')),
                artistSignup: @json(route('artist.signup.form')),
                privacy: 'https://tattoome.net/privacy-policy-3/',
                terms: 'https://tattoome.net/privacy-policy-3/',
            },
        };
    </script>
    @php
        // Local only: load an alternative Vite build from public/__build/<name> (cookie tm_build=<name>), for previewing branches side by side.
        $previewBuild = app()->environment('local') ? request()->cookie('tm_build') : null;
        if ($previewBuild && preg_match('/^[a-z0-9-]+$/', $previewBuild) && is_file(public_path("__build/{$previewBuild}/manifest.json"))) {
            \Illuminate\Support\Facades\Vite::useBuildDirectory("__build/{$previewBuild}");
        }
    @endphp
    @vite('resources/spa/main.js')
</head>
<body class="min-h-dvh font-sans">
    <div id="app"></div>
</body>
</html>
