
const CACHE_NAME = 'alendario-static-v1';

const ARQUIVOS = [
    '/assets/css/style.css',
    '/assets/js/app.js',
    '/assets/img/pwa-192.png',
    '/assets/img/pwa-512.png'
];

// Instalação e armazenamento dos arquivos estáticos
self.addEventListener('install', event => {

    event.waitUntil(
        caches.open(CACHE_NAME)
            .then(cache => cache.addAll(ARQUIVOS))
            .then(() => self.skipWaiting())
    );

});

// Ativação e limpeza de caches antigos
self.addEventListener('activate', event => {

    event.waitUntil(
        caches.keys().then(chaves => {

            return Promise.all(
                chaves
                    .filter(chave => chave !== CACHE_NAME)
                    .map(chave => caches.delete(chave))
            );

        }).then(() => self.clients.claim())
    );

});

// Cache somente de arquivos estáticos
self.addEventListener('fetch', event => {

    const request = event.request;
    const url = new URL(request.url);

    if (
        request.method !== 'GET' ||
        url.origin !== self.location.origin ||
        !/\.(css|js|png|jpg|jpeg|svg|woff2?)$/i.test(url.pathname)
    ) {
        return;
    }

    event.respondWith(

        caches.match(request).then(resposta => {

            if (resposta) {
                return resposta;
            }

            return fetch(request).then(response => {

                if (response.ok) {

                    const copia = response.clone();

                    caches.open(CACHE_NAME).then(cache => {
                        cache.put(request, copia);
                    });

                }

                return response;

            });

        })

    );

});
