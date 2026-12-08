<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title inertia>{{ config('app.name', 'Laravel') }}</title>

        {{-- Apply the saved theme and menu state before the first paint. --}}
        <script>
            (function () {
                try {
                    var root = document.documentElement;
                    var theme = localStorage.getItem('dcrm.theme');

                    if (theme === 'light' || theme === 'dark') {
                        root.setAttribute('data-theme', theme);
                    }

                    if (localStorage.getItem('dcrm.sidebar') === 'collapsed') {
                        root.setAttribute('data-sidebar', 'collapsed');
                    }
                } catch (error) {}
            })();
        </script>

        @if (config('app.first_frame_probe'))
            {{-- Browser tests read the page colour of the very first frame. --}}
            <script>
                requestAnimationFrame(function () {
                    window.__firstFrame = getComputedStyle(document.documentElement).getPropertyValue('--color-page').trim();
                });
            </script>
        @endif

        @vite(['resources/css/app.css', 'resources/js/app.ts'])
        @inertiaHead
    </head>
    <body>
        @inertia
    </body>
</html>
