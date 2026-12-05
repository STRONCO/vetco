const VETCO_SW_VERSION = 'vetco-pwa-v2';

const OFFLINE_HTML = `<!DOCTYPE html>
<html lang="es-MX">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sin conexión — VETCO</title>
    <style>
        body { margin: 0; min-height: 100vh; display: grid; place-items: center; background: #0e1118; color: #f8fafc; font-family: system-ui, -apple-system, sans-serif; padding: 24px; }
        .card { max-width: 400px; width: 100%; background: #161b26; border: 1px solid #263042; border-radius: 18px; padding: 28px; text-align: center; }
        .icon { width: 52px; height: 52px; margin: 0 auto 14px; border-radius: 14px; background: linear-gradient(135deg, #3b82f6, #1d4ed8); display: grid; place-items: center; }
        h1 { font-size: 18px; margin: 0 0 8px; }
        p { font-size: 13px; color: #94a3b8; margin: 0 0 20px; line-height: 1.5; }
        button { background: #2563eb; color: #fff; border: 0; border-radius: 10px; padding: 10px 18px; font-weight: 600; font-size: 13px; cursor: pointer; }
    </style>
</head>
<body>
    <div class="card">
        <div class="icon">
            <svg width="26" height="26" viewBox="0 0 40 40" fill="none"><path d="M17 7h6v10h10v6H23v10h-6V23H7v-6h10V7z" fill="#fff"/></svg>
        </div>
        <h1>Sin conexión a internet</h1>
        <p>VETCO necesita conexión con el servidor para mantener los expedientes y citas sincronizados.</p>
        <button type="button" onclick="window.location.reload()">Reintentar conexión</button>
    </div>
</body>
</html>`;

self.addEventListener('install', () => {
    self.skipWaiting();
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys().then((keys) =>
            Promise.all(keys.filter((key) => key !== VETCO_SW_VERSION).map((key) => caches.delete(key)))
        ).then(() => self.clients.claim())
    );
});

self.addEventListener('fetch', (event) => {
    if (event.request.method !== 'GET' || event.request.mode !== 'navigate') {
        return;
    }

    event.respondWith(
        fetch(event.request).catch(() =>
            new Response(OFFLINE_HTML, {
                status: 503,
                headers: { 'Content-Type': 'text/html; charset=utf-8' },
            })
        )
    );
});
