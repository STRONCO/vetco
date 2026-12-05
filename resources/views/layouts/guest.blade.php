<!DOCTYPE html>
<html lang="es-MX" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#0e1118">
    <meta name="application-name" content="VETCO">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="VETCO">
    <link rel="manifest" href="{{ asset('manifest.json') }}?v=2">
    <link rel="icon" href="{{ asset('favicon.ico') }}?v=2" sizes="any">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('icons/icon-180.png') }}?v=2">
    <link rel="icon" type="image/png" sizes="192x192" href="{{ asset('icons/icon-192.png') }}?v=2">
    <title>@yield('title', 'Acceso') — VETCO</title>
    <style>html[data-theme="dark"],html[data-theme="dark"] body{background:#0e1118;color:#f1f5f9}html[data-theme="light"],html[data-theme="light"] body{background:#f8fafc;color:#0f172a}</style>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap">
    <script>
        (function () {
            try {
                var saved = localStorage.getItem('vetco_ui_theme');
                if (saved === 'dark' || saved === 'light') {
                    document.documentElement.setAttribute('data-theme', saved);
                } else if (saved === 'purple') {
                    document.documentElement.setAttribute('data-theme', 'dark');
                }
                var savedAccent = localStorage.getItem('vetco_ui_accent');
                if (savedAccent && /^#[0-9a-f]{6}$/i.test(savedAccent)) {
                    document.documentElement.setAttribute('data-accent', savedAccent);
                    document.documentElement.style.setProperty('--user-accent', savedAccent);
                }
            } catch (_) {}
        })();
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-dvh flex items-center justify-center p-4 sm:p-6">
    <div class="w-full max-w-md">
        @yield('content')
    </div>
</body>
</html>
