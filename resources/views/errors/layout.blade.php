<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('code') · @yield('title') | VETCO</title>
    <style>
        body { margin: 0; font-family: system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif; background: #0f172a; color: #f8fafc; min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 24px; }
        .card { max-width: 480px; width: 100%; background: #1e293b; border: 1px solid rgba(255,255,255,.1); border-radius: 18px; padding: 32px; text-align: center; box-shadow: 0 24px 50px rgba(0,0,0,.35); }
        .code { font-size: 48px; font-weight: 800; letter-spacing: -.03em; color: #60a5fa; line-height: 1; }
        h1 { margin: 14px 0 8px; font-size: 20px; font-weight: 700; }
        p { margin: 0 0 24px; font-size: 14px; color: #94a3b8; line-height: 1.55; }
        .actions { display: flex; gap: 10px; justify-content: center; flex-wrap: wrap; }
        .btn { display: inline-flex; align-items: center; justify-content: center; padding: 10px 18px; border-radius: 10px; font-size: 13px; font-weight: 600; text-decoration: none; cursor: pointer; border: 1px solid transparent; }
        .btn-primary { background: #2563eb; color: #fff; }
        .btn-outline { background: transparent; border-color: rgba(255,255,255,.2); color: #e2e8f0; }
    </style>
</head>
<body>
    <main class="card">
        <div class="code">@yield('code')</div>
        <h1>@yield('title')</h1>
        <p>@yield('message')</p>
        <div class="actions">
            <a href="{{ url('/') }}" class="btn btn-outline" onclick="if (window.history.length > 1) { window.history.back(); return false; }">← Regresar</a>
            <a href="{{ url('/') }}" class="btn btn-primary">Ir al inicio</a>
        </div>
    </main>
</body>
</html>
