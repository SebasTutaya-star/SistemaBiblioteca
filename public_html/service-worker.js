/* Biblioteca Escolar I.E. San Juan: shell offline sin almacenar contenido privado. */
const CACHE = 'biblioteca-san-juan-shell-v5';
const SHELL = [
  './',
  './index.php?p=login',
  './manifest.webmanifest?v=2',
  './assets/css/fuentes.css?v=stitch-8',
  './assets/css/estilos.css?v=stitch-10',
  './assets/css/movimiento.css?v=stitch-8',
  './assets/css/catalogo-fotografico.css?v=3',
  './assets/css/bienvenida.css?v=stitch-10',
  './assets/css/pwa.css?v=1',
  './assets/js/movimiento.js?v=stitch-8',
  './assets/js/app.js?v=stitch-14',
  './assets/js/interfaz.js?v=stitch-8',
  './assets/js/bienvenida.js?v=stitch-8',
  './assets/fonts/stitch-font-7.woff2',
  './assets/img/insignia-san-juan.png?v=institucion-1',
  './assets/img/pwa/icon-192.png?v=2',
  './assets/img/pwa/icon-512.png?v=2',
  './assets/img/pwa/icon-maskable-512.png',
  './assets/img/pwa/apple-touch-icon.png'
];

self.addEventListener('install', event => {
  event.waitUntil(caches.open(CACHE).then(cache => cache.addAll(SHELL)).then(() => self.skipWaiting()));
});

self.addEventListener('activate', event => {
  event.waitUntil(caches.keys().then(keys => Promise.all(keys.filter(key => key !== CACHE).map(key => caches.delete(key)))).then(() => self.clients.claim()));
});

self.addEventListener('fetch', event => {
  const request = event.request;
  const url = new URL(request.url);
  if (request.method !== 'GET' || url.origin !== self.location.origin) return;

  // Las páginas con sesión y datos se solicitan siempre a la red. Solo se
  // ofrece el acceso de ingreso sin conexión si el servidor no responde.
  if (request.mode === 'navigate') {
    event.respondWith(fetch(request).catch(() => caches.match('./index.php?p=login')));
    return;
  }

  if (!url.pathname.includes('/assets/') && !url.pathname.endsWith('/manifest.webmanifest')) return;
  event.respondWith(caches.match(request).then(cached => cached || fetch(request).then(response => {
    if (response.ok) {
      const copy = response.clone();
      caches.open(CACHE).then(cache => cache.put(request, copy));
    }
    return response;
  })));
});
